<?php

use App\Http\Controllers\AdminCompanyIndexController;
use App\Http\Controllers\AdminGroupIndexController;
use App\Http\Controllers\AdminGroupShowController;
use App\Http\Controllers\CompanyLookupController;
use App\Http\Controllers\CompanyPersonDetachController;
use App\Http\Controllers\CompanyRegistrationController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardController::class)->name('dashboard');
Route::get('/admin/empresas', AdminCompanyIndexController::class)->name('admin.companies.index');
Route::get('/admin/grupos', AdminGroupIndexController::class)->name('admin.groups.index');
Route::get('/admin/grupos/{group}', AdminGroupShowController::class)->name('admin.groups.show');
Route::get('/consultas/cnpj/{cnpj}', CompanyLookupController::class)->name('companies.lookup');
Route::delete('/cadastros/empresas/participantes/{companyPerson}', CompanyPersonDetachController::class)->name('companies.people.detach');
Route::get('/cadastros/empresas', AdminCompanyIndexController::class)->name('companies.index');
Route::get('/cadastros/empresas/novo', CompanyRegistrationController::class)->name('companies.create');
