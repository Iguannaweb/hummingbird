<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

use PrestaShop\PrestaShop\Adapter\Image\ImageRetriever;
use PrestaShop\PrestaShop\Adapter\Presenter\Product\ProductListingPresenter;
use PrestaShop\PrestaShop\Adapter\Product\PriceFormatter;
use PrestaShop\PrestaShop\Adapter\Product\ProductColorsRetriever;

class Ju_Preorders extends Module
{
    const CATEGORY = 'JU_PREORDER_CATEGORY';
    const LIMIT = 'JU_PREORDER_LIMIT';
    const NEW_LIMIT = 'JU_NEWARRIVALS_LIMIT';

    public function __construct()
    {
        $this->name = 'ju_preorders';
        $this->tab = 'front_office_features';
        $this->version = '1.0.0';
        $this->author = 'Francisco Gálvez & AmigIA';
        $this->bootstrap = true;
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => '9.2.0', 'max' => _PS_VERSION_];
        parent::__construct();
        $this->displayName = 'Jugamos Una - Preventas';
        $this->description = 'Bloque de preventas por categoría y configuración de novedades sin preventas.';
    }

    public function install()
    {
        return parent::install() && $this->registerHook('displayHome')
            && Configuration::updateValue(self::CATEGORY, 0)
            && Configuration::updateValue(self::LIMIT, 4)
            && Configuration::updateValue(self::NEW_LIMIT, 4);
    }

    public function uninstall()
    {
        return parent::uninstall();
    }

    private function esc($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function formToken()
    {
        return hash_hmac('sha256', $this->name . '|' . (int) $this->context->employee->id
            . '|' . (int) $this->context->shop->id . '|' . (int) $this->context->employee->id_profile, _COOKIE_KEY_);
    }

    public function getContent()
    {
        if (Shop::isFeatureActive() && Shop::getContext() !== Shop::CONTEXT_SHOP) {
            return $this->displayWarning('Selecciona una tienda concreta antes de configurar este módulo.');
        }
        $categories = Category::getSimpleCategories((int) $this->context->language->id) ?: [];
        $ids = array_map('intval', array_column($categories, 'id_category'));
        $output = '';
        if (isset($_POST['ju_preorders_save'])) {
            $token = $_POST['ju_preorders_csrf'] ?? '';
            $cat = filter_var($_POST['ju_category'] ?? null, FILTER_VALIDATE_INT);
            $limit = filter_var($_POST['ju_limit'] ?? null, FILTER_VALIDATE_INT);
            $newLimit = filter_var($_POST['ju_new_limit'] ?? null, FILTER_VALIDATE_INT);
            if (!is_string($token) || !hash_equals($this->formToken(), $token)) {
                $output .= $this->displayError('Token incorrecto. Recarga la configuración.');
            } elseif ($cat === false || $cat < 0 || ($cat && !in_array($cat, $ids, true))
                || $limit === false || $limit < 1 || $limit > 24
                || $newLimit === false || $newLimit < 1 || $newLimit > 24) {
                $output .= $this->displayError('Revisa la categoría y las cantidades (1 a 24).');
            } else {
                $ok = Configuration::updateValue(self::CATEGORY, $cat)
                    && Configuration::updateValue(self::LIMIT, $limit)
                    && Configuration::updateValue(self::NEW_LIMIT, $newLimit);
                $output .= $ok ? $this->displayConfirmation('Configuración guardada.') : $this->displayError('No se pudo guardar la configuración.');
            }
        }
        $selected = (int) Configuration::get(self::CATEGORY);
        $options = '<option value="0">-- Sin configurar --</option>';
        foreach ($categories as $category) {
            $id = (int) $category['id_category'];
            $options .= '<option value="' . $id . '"' . ($id === $selected ? ' selected' : '') . '>'
                . $this->esc($category['name']) . ' (#' . $id . ')</option>';
        }
        return $output . '<div class="panel"><h3>Preventas y novedades</h3>'
            . '<p>Selecciona la categoría que identifica las preventas. Se incluyen sus productos asociados directamente, no las subcategorías.</p>'
            . '<form method="post"><input type="hidden" name="ju_preorders_csrf" value="' . $this->esc($this->formToken()) . '">'
            . '<div class="form-group"><label for="ju_category">Categoría de preventas</label><select class="form-control" id="ju_category" name="ju_category">' . $options . '</select></div>'
            . '<div class="form-group"><label for="ju_limit">Productos en preventas</label><input class="form-control" type="number" min="1" max="24" id="ju_limit" name="ju_limit" value="' . $this->limit(self::LIMIT) . '"></div>'
            . '<div class="form-group"><label for="ju_new_limit">Productos en novedades sin preventas</label><input class="form-control" type="number" min="1" max="24" id="ju_new_limit" name="ju_new_limit" value="' . $this->limit(self::NEW_LIMIT) . '"></div>'
            . '<p>Para evitar duplicados, instala Jugamos Una - Novedades y desengancha ps_newproducts de displayHome. No se modifican las reglas de stock ni de compra.</p>'
            . '<button type="submit" class="btn btn-primary" name="ju_preorders_save" value="1">Guardar</button></form></div>';
    }

    private function limit($key)
    {
        return max(1, min(24, (int) (Configuration::get($key) ?: 4)));
    }

    private function presentProducts(array $raw)
    {
        if (!$raw) {
            return [];
        }
        $assembler = new ProductAssembler($this->context);
        $factory = new ProductPresenterFactory($this->context);
        $presenter = new ProductListingPresenter(
            new ImageRetriever($this->context->link),
            $this->context->link,
            new PriceFormatter(),
            new ProductColorsRetriever(),
            $this->context->getTranslator()
        );
        $settings = $factory->getPresentationSettings();
        $products = [];
        foreach ($assembler->assembleProducts($raw) as $product) {
            $products[] = $presenter->present($settings, $product, $this->context->language);
        }
        return $products;
    }

    public function hookDisplayHome($params)
    {
        $id = (int) Configuration::get(self::CATEGORY);
        if (!$id) {
            return '';
        }
        $category = new Category($id, (int) $this->context->language->id, (int) $this->context->shop->id);
        if (!Validate::isLoadedObject($category) || !$category->active || !$category->isAssociatedToShop()
            || !$category->checkAccess((int) $this->context->customer->id)) {
            return '';
        }
        $raw = $category->getProducts((int) $this->context->language->id, 1, $this->limit(self::LIMIT), 'position', 'asc');
        $products = $this->presentProducts(is_array($raw) ? $raw : []);
        if (!$products) {
            return '';
        }
        $this->context->smarty->assign([
            'ju_preorder_products' => $products,
            'ju_preorder_url' => $this->context->link->getCategoryLink($category),
        ]);
        return $this->fetch('module:ju_preorders/views/templates/hook/preorders.tpl');
    }

    public function renderNewArrivals()
    {
        if (!(int) Configuration::get('PS_NB_DAYS_NEW_PRODUCT')) {
            return '';
        }
        $category = (int) Configuration::get(self::CATEGORY);
        $limit = $this->limit(self::NEW_LIMIT);
        $raw = [];
        $seen = [];
        // Refill from native new-product pages after excluding preorder category members.
        $batch = 48;
        for ($page = 1; $page <= 10 && count($raw) < $limit; ++$page) {
            $rows = Product::getNewProducts((int) $this->context->language->id, $page, $batch, false, 'date_add', 'DESC', $this->context);
            if (!is_array($rows) || !$rows) {
                break;
            }
            $ids = array_unique(array_map('intval', array_column($rows, 'id_product')));
            $excluded = [];
            if ($category && $ids) {
                $members = Db::getInstance()->executeS('SELECT id_product FROM `' . _DB_PREFIX_ . 'category_product` WHERE id_category = ' . $category . ' AND id_product IN (' . implode(',', $ids) . ')');
                if ($members === false) {
                    return '';
                }
                $excluded = array_fill_keys(array_map('intval', array_column($members, 'id_product')), true);
            }
            foreach ($rows as $row) {
                $id = (int) $row['id_product'];
                if (!isset($excluded[$id]) && !isset($seen[$id])) {
                    $raw[] = $row;
                    $seen[$id] = true;
                    if (count($raw) >= $limit) {
                        break;
                    }
                }
            }
            if (count($rows) < $batch) {
                break;
            }
        }
        $products = $this->presentProducts($raw);
        if (!$products) {
            return '';
        }
        $this->context->smarty->assign([
            'ju_new_products' => $products,
            'ju_new_url' => $this->context->link->getPageLink('new-products'),
        ]);
        return $this->fetch('module:ju_preorders/views/templates/hook/newarrivals.tpl');
    }
}
