<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 *
 * Router settings (default controller, auto-routing, etc.) live in
 * app/Config/Routing.php. Auto-routing is disabled: every route is listed here.
 */

// Public pages
$routes->get('/', 'Home::index');
$routes->get('mentalbot', 'MentalBot::index');
$routes->post('mentalbot/ask', 'MentalBot::ask');

// Admin authentication and two-factor authentication
$routes->get('AdministratorSign-In', 'Auth::showLogin');
$routes->post('login', 'Auth::login');
$routes->get('admin/enable-2fa', 'TwoFAController::enable');
$routes->post('admin/enable-2fa', 'TwoFAController::enableVerify');
$routes->get('admin/verify-2fa', 'TwoFAController::verify');
$routes->post('admin/verify-2fa', 'TwoFAController::verifyProcess');
$routes->post('admin/disable-2fa', 'TwoFAController::disable');

// Logout (admin and user)
$routes->get('logout', 'Auth::logout');
$routes->get('logoutExpertSystem', 'Auth::logoutExpertSystem');

// User authentication, Google login and registration with email OTP
$routes->get('login-user', 'Auth::showLoginUser');
$routes->post('login-user', 'Auth::loginUser');
$routes->get('login-google', 'Auth::loginGoogle');
$routes->get('login-google/callback', 'Auth::googleCallback');
$routes->get('register', 'RegisterController::register');
$routes->post('register', 'RegisterController::register');
$routes->get('verify-otp', 'RegisterController::verifyOTP');
$routes->post('verify-otp', 'RegisterController::verifyOTP');
$routes->post('resend-otp', 'RegisterController::resendOTP');

// Password reset
$routes->get('forgot-password', 'ResetPasswordController::forgotPassword');
$routes->post('forgot-password', 'ResetPasswordController::processForgotPassword');
$routes->get('reset-password/(:any)', 'ResetPasswordController::showResetForm/$1', ['as' => 'password.reset']);
$routes->post('reset-password', 'ResetPasswordController::reset', ['as' => 'password.update']);

// Admin panel (role: admin)
$routes->group('admin', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'DashboardController::index');

    // Symptoms (gejala)
    $routes->get('master_gejala', 'MasterGejalaController::index');
    $routes->get('master_gejala/new', 'MasterGejalaController::new');
    $routes->post('master_gejala/simpan', 'MasterGejalaController::simpan');
    $routes->get('master_gejala/edit/(:num)', 'MasterGejalaController::edit/$1');
    $routes->post('master_gejala/update/(:num)', 'MasterGejalaController::update/$1');
    $routes->delete('master_gejala/delete/(:num)', 'MasterGejalaController::delete/$1');

    // Depression levels (penyakit)
    $routes->get('master_penyakit', 'MasterPenyakitController::index');
    $routes->get('master_penyakit/new', 'MasterPenyakitController::new');
    $routes->post('master_penyakit/simpan', 'MasterPenyakitController::simpan');
    $routes->get('master_penyakit/edit/(:num)', 'MasterPenyakitController::edit/$1');
    $routes->post('master_penyakit/update/(:num)', 'MasterPenyakitController::update/$1');
    $routes->delete('master_penyakit/(:num)', 'MasterPenyakitController::delete/$1');

    // Rules and expert certainty factors (aturan)
    $routes->get('master_aturan', 'MasterAturanController::index');
    $routes->get('master_aturan/new', 'MasterAturanController::new');
    $routes->post('master_aturan/simpan', 'MasterAturanController::simpan');
    $routes->get('master_aturan/edit/(:num)', 'MasterAturanController::edit/$1');
    $routes->post('master_aturan/update/(:num)', 'MasterAturanController::update/$1');
    $routes->delete('master_aturan/delete/(:num)', 'MasterAturanController::delete/$1');

    // FAQ
    $routes->get('master_faq', 'MasterFaqController::index');
    $routes->get('master_faq/new', 'MasterFaqController::new');
    $routes->post('master_faq/simpan', 'MasterFaqController::simpan');
    $routes->get('master_faq/edit/(:num)', 'MasterFaqController::edit/$1');
    $routes->post('master_faq/update/(:num)', 'MasterFaqController::update/$1');
    $routes->post('master_faq/delete/(:num)', 'MasterFaqController::delete/$1');

    // Diagnosis reports and exports (Excel, PDF, print)
    $routes->get('master_laporan', 'MasterLaporanController::index');
    $routes->get('master_laporan/lihat/(:num)', 'MasterLaporanController::lihat/$1');
    $routes->get('master_laporan/cetakExcel', 'MasterLaporanController::cetakExcel');
    $routes->get('master_laporan/cetakPdf', 'MasterLaporanController::cetakPdf');
    $routes->get('master_laporan/cetakLangsung', 'MasterLaporanController::cetakLangsung');
    $routes->post('master_laporan/softDeleteAll', 'MasterLaporanController::softDeleteAll');
    $routes->post('master_laporan/delete/(:num)', 'MasterLaporanController::delete/$1');
    $routes->get('master_laporan/unduhDiagnosis/(:any)', 'MasterLaporanController::unduhDiagnosis/$1');

    // Registered users and their activity log
    $routes->get('master_user', 'MasterUserController::indexUser');
    $routes->post('master_user/truncate', 'MasterUserController::truncateDataUser');
    $routes->post('master_user/hapus/(:num)', 'MasterUserController::hapus/$1');
    $routes->get('master_user/activity/(:num)', 'MasterUserController::activity/$1');

    // Recycle bin for soft-deleted records
    $routes->get('recycle_bin', 'RecycleBinController::index');
    $routes->post('recycle_bin/restore/(:any)/(:num)', 'RecycleBinController::restore/$1/$2');
    $routes->post('recycle_bin/force_delete/(:any)/(:num)', 'RecycleBinController::force_delete/$1/$2');
    $routes->post('recycle_bin/restore_all/(:any)', 'RecycleBinController::restore_all/$1');
    $routes->post('recycle_bin/force_delete_all/(:any)', 'RecycleBinController::force_delete_all/$1');
    $routes->delete('recycle_bin/force_delete/(:any)/(:num)', 'RecycleBinController::force_delete/$1/$2');

    // Registration OTP codes and password-reset tokens
    $routes->get('master_otp', 'OTPController::index');
    $routes->delete('master_otp/(:num)', 'OTPController::delete/$1');
    $routes->get('master_otp/truncateData', 'OTPController::truncateData');
    $routes->get('master_token', 'OTPController::indexToken');
    $routes->delete('master_token/(:num)', 'OTPController::hapus/$1');
    $routes->get('master_token/truncateDataToken', 'OTPController::truncateDataToken');
});

// Depression screening (role: user)
$routes->group('user', ['filter' => 'auth'], static function ($routes) {
    $routes->get('cek_diagnosis', 'MasterDiagnosisController::cek_diagnosis');
    $routes->post('hasil_diagnosis', 'MasterDiagnosisController::hitung');
    $routes->get('diagnosis/cetak_diagnosis', 'MasterDiagnosisController::cetakDiagnosis');
    $routes->get('diagnosis/wellness', 'MasterDiagnosisController::wellness');
    $routes->get('diagnosis/error', 'MasterDiagnosisController::errorPage');
    $routes->get('error-page', 'MasterDiagnosisController::errorPage');
});
