<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// ---------------------------------------------------------------- Storefront
$routes->get('/', 'HomeController::index');

$routes->get('shop', 'ShopController::index');
$routes->get('shop/category/(:segment)', 'ShopController::category/$1');
$routes->get('product/(:segment)', 'ShopController::show/$1');
$routes->post('product/(:num)/price', 'ShopController::price/$1');           // AJAX variant price (server-validated)
$routes->post('product/(:num)/review', 'ReviewController::store/$1');
$routes->get('search/suggest', 'ShopController::suggest');

$routes->get('about', 'PageController::about');
$routes->get('faq', 'PageController::faq');
$routes->get('safe-use', 'PageController::safeUse');
$routes->get('terms', 'PageController::terms');
$routes->get('privacy', 'PageController::privacy');
$routes->get('shipping-returns', 'PageController::shipping');
$routes->get('contact', 'ContactController::index');
$routes->post('contact', 'ContactController::store');
$routes->post('newsletter', 'ContactController::newsletter');

// Cart
$routes->get('cart', 'CartController::index');
$routes->get('cart/mini', 'CartController::mini');
$routes->post('cart/add', 'CartController::add');
$routes->post('cart/add-many', 'CartController::addMany');
$routes->post('cart/update', 'CartController::update');
$routes->post('cart/remove', 'CartController::remove');
$routes->post('cart/clear', 'CartController::clear');
$routes->post('cart/coupon', 'CartController::coupon');
$routes->post('cart/coupon/remove', 'CartController::removeCoupon');
$routes->post('cart/shipping', 'CartController::shipping');
$routes->post('cart/remove-bundle', 'CartController::removeBundle');

// Build-your-own bundle
$routes->get('build-a-bundle', 'BundleController::index');
$routes->post('bundle/add', 'BundleController::add');
$routes->post('bundle/save', 'BundleController::save');

// Checkout & payments
$routes->get('checkout', 'CheckoutController::index');
$routes->post('checkout', 'CheckoutController::place');
$routes->get('checkout/pay/(:segment)', 'CheckoutController::pay/$1');
$routes->get('checkout/success/(:segment)', 'CheckoutController::success/$1');
$routes->get('checkout/cancelled/(:segment)', 'CheckoutController::cancelled/$1');
$routes->post('payfast/itn', 'CheckoutController::itn');

// Browser installer/updater (only active while installer.key is set in .env)
$routes->get('install', 'InstallController::index');
$routes->post('install', 'InstallController::run');
$routes->get('order/(:segment)/invoice', 'CheckoutController::invoice/$1');

// Feature pages
$routes->get('track', 'TrackController::index');
$routes->post('track', 'TrackController::lookup');
$routes->get('quick-order', 'ToolsController::quickOrder');
$routes->get('leaflet/(:num)', 'ToolsController::leaflet/$1');
$routes->get('compare', 'ToolsController::compare');
$routes->post('compare/toggle', 'ToolsController::compareToggle');
$routes->get('wishlist', 'ToolsController::wishlist');
$routes->post('wishlist/toggle', 'ToolsController::wishlistToggle');
$routes->post('stock-alert', 'ToolsController::stockAlert');
$routes->get('quote', 'QuoteController::index');
$routes->post('quote', 'QuoteController::store');

// Customer accounts
$routes->group('account', static function ($routes) {
    $routes->get('login', 'AuthController::login');
    $routes->post('login', 'AuthController::attempt');
    $routes->get('register', 'AuthController::register');
    $routes->post('register', 'AuthController::store');
    $routes->get('logout', 'AuthController::logout');
    $routes->get('forgot', 'AuthController::forgot');
    $routes->post('forgot', 'AuthController::sendReset');
    $routes->get('reset/(:segment)', 'AuthController::reset/$1');
    $routes->post('reset/(:segment)', 'AuthController::doReset/$1');
});
$routes->group('account', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'AccountController::index');
    $routes->get('orders', 'AccountController::orders');
    $routes->get('orders/(:segment)', 'AccountController::order/$1');
    $routes->post('orders/(:segment)/reorder', 'AccountController::reorder/$1');
    $routes->get('addresses', 'AccountController::addresses');
    $routes->post('addresses', 'AccountController::saveAddress');
    $routes->post('addresses/(:num)/delete', 'AccountController::deleteAddress/$1');
    $routes->get('profile', 'AccountController::profile');
    $routes->post('profile', 'AccountController::saveProfile');
    $routes->post('password', 'AccountController::savePassword');
    $routes->post('apply-account', 'AccountController::applyAccount');
    $routes->get('lists', 'AccountController::lists');
    $routes->post('lists', 'AccountController::createList');
    $routes->post('lists/from-cart', 'AccountController::listFromCart');
    $routes->get('lists/(:num)', 'AccountController::list/$1');
    $routes->post('lists/(:num)/add', 'AccountController::listAddItem/$1');
    $routes->post('lists/(:num)/update', 'AccountController::listUpdate/$1');
    $routes->post('lists/(:num)/to-cart', 'AccountController::listToCart/$1');
    $routes->post('lists/(:num)/delete', 'AccountController::deleteList/$1');
    $routes->get('quotes', 'AccountController::quotes');
});

// ---------------------------------------------------------------- Admin panel
$routes->get('admin/login', 'Admin\AuthController::login');
$routes->post('admin/login', 'Admin\AuthController::attempt');
$routes->get('admin/logout', 'Admin\AuthController::logout');

$routes->group('admin', ['filter' => 'admin', 'namespace' => 'App\Controllers\Admin'], static function ($routes) {
    $routes->get('/', 'DashboardController::index');

    $routes->get('products', 'ProductsController::index');
    $routes->get('products/new', 'ProductsController::create');
    $routes->post('products', 'ProductsController::store');
    $routes->get('products/(:num)/edit', 'ProductsController::edit/$1');
    $routes->post('products/(:num)', 'ProductsController::update/$1');
    $routes->post('products/(:num)/delete', 'ProductsController::delete/$1');
    $routes->post('products/(:num)/duplicate', 'ProductsController::duplicate/$1');
    $routes->post('products/bulk', 'ProductsController::bulk');

    $routes->get('categories', 'CategoriesController::index');
    $routes->post('categories', 'CategoriesController::save');
    $routes->post('categories/(:num)/delete', 'CategoriesController::delete/$1');

    $routes->get('bulk-pricing', 'BulkPricingController::index');
    $routes->post('bulk-pricing/settings', 'BulkPricingController::saveSettings');
    $routes->post('bulk-pricing/products', 'BulkPricingController::saveProducts');

    $routes->get('inventory', 'InventoryController::index');
    $routes->post('inventory', 'InventoryController::update');

    $routes->get('orders', 'OrdersController::index');
    $routes->get('orders/export', 'OrdersController::export');
    $routes->get('orders/(:num)', 'OrdersController::show/$1');
    $routes->post('orders/(:num)/status', 'OrdersController::status/$1');
    $routes->post('orders/(:num)/note', 'OrdersController::note/$1');
    $routes->post('orders/(:num)/tracking', 'OrdersController::tracking/$1');
    $routes->post('orders/(:num)/paid', 'OrdersController::markPaid/$1');
    $routes->get('orders/(:num)/invoice', 'OrdersController::invoice/$1');

    $routes->get('customers', 'CustomersController::index');
    $routes->get('customers/export', 'CustomersController::export');
    $routes->get('customers/(:num)', 'CustomersController::show/$1');
    $routes->post('customers/(:num)', 'CustomersController::update/$1');

    $routes->get('quotes', 'QuotesController::index');
    $routes->get('quotes/(:num)', 'QuotesController::show/$1');
    $routes->post('quotes/(:num)', 'QuotesController::update/$1');

    $routes->get('coupons', 'CouponsController::index');
    $routes->post('coupons', 'CouponsController::save');
    $routes->post('coupons/(:num)/delete', 'CouponsController::delete/$1');

    $routes->get('reviews', 'ReviewsController::index');
    $routes->post('reviews/(:num)', 'ReviewsController::moderate/$1');

    $routes->get('messages', 'MessagesController::index');
    $routes->get('messages/(:num)', 'MessagesController::show/$1');
    $routes->post('messages/(:num)/delete', 'MessagesController::delete/$1');
    $routes->get('subscribers', 'MessagesController::subscribers');

    $routes->get('reports', 'ReportsController::index');
    $routes->get('activity', 'ReportsController::activity');

    $routes->get('shipping', 'SettingsController::shipping');
    $routes->post('shipping', 'SettingsController::saveShipping');

    $routes->group('', ['filter' => 'admin:admin'], static function ($routes) {
        $routes->get('settings', 'SettingsController::index');
        $routes->post('settings', 'SettingsController::save');
        $routes->get('staff', 'SettingsController::staff');
        $routes->post('staff', 'SettingsController::saveStaff');
        $routes->get('import', 'ImportController::index');
        $routes->post('import', 'ImportController::run');
    });
});

$routes->set404Override('App\Controllers\PageController::notFound');
