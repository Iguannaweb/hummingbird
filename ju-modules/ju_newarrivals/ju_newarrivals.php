<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

class Ju_Newarrivals extends Module
{
    public function __construct()
    {
        $this->name = 'ju_newarrivals';
        $this->tab = 'front_office_features';
        $this->version = '1.0.0';
        $this->author = 'Francisco Gálvez & AmigIA';
        $this->bootstrap = true;
        $this->need_instance = 0;
        $this->dependencies = ['ju_preorders'];
        $this->ps_versions_compliancy = ['min' => '9.2.0', 'max' => _PS_VERSION_];
        parent::__construct();
        $this->displayName = 'Jugamos Una - Novedades';
        $this->description = 'Novedades de portada sin productos de la categoría de preventas.';
    }

    public function install()
    {
        return Module::isInstalled('ju_preorders') && parent::install() && $this->registerHook('displayHome');
    }

    public function getContent()
    {
        return '<div class="panel"><h3>Novedades</h3><p>Configura la categoría de preventas y la cantidad de novedades desde Jugamos Una - Preventas. Desengancha el módulo nativo ps_newproducts de displayHome para evitar duplicar el bloque.</p></div>';
    }

    public function hookDisplayHome($params)
    {
        if (!Module::isEnabled('ju_preorders')) {
            return '';
        }
        $module = Module::getInstanceByName('ju_preorders');
        return $module && method_exists($module, 'renderNewArrivals') ? $module->renderNewArrivals() : '';
    }
}
