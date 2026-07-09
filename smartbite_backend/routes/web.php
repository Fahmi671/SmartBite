<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('auth.login');
});

Route::get('/dashboard', function () {
    return view('home.managerhomepage');
});

Route::get('/analytics', function () {
    return view('analytics.dashboard');
});

Route::get('/qrimage', function () {
    return view('home.qrimage');
});

Route::get('/menu/listmenuitem', function () {
    return view('menu.listmenuitem');
});

Route::get('/menu/additem', function () {
    return view('menu.additem');
});

Route::get('/menu/viewmenuitem', function () {
    return view('menu.viewmenuitem');
});

Route::get('/menu/editmenuitem', function () {
    return view('menu.editmenuitem');
});

Route::get('/menu/listcategory', function () {
    return view('menu.listcategory');
});

Route::get('/menu/addcategory', function () {
    return view('menu.addcategory');
});

Route::get('/menu/editcategory', function () {
    return view('menu.editcategory');
});

Route::get('/menu/listmodifiers', function () {
    return view('menu.listmodifiers');
});

Route::get('/menu/addmodifier', function () {
    return view('menu.addmodifier');
});

Route::get('/menu/editmodifier', function () {
    return view('menu.editmodifier');
});

Route::get('/staff/listofstaffaccount', function () {
    return view('staff.listofstaffaccount');
});

Route::get('/staff/addstaffaccount', function () {
    return view('staff.addstaffaccount');
});

Route::get('/staff/editstaffaccount', function () {
    return view('staff.editstaffaccount');
});

Route::get('/inventory/listinventory', function () {
    return view('inventory.listinventory');
});

Route::get('/inventory/addingredient', function () {
    return view('inventory.addingredient');
});

Route::get('/inventory/editingredient', function () {
    return view('inventory.editingredient');
});

Route::get('/prediction/demandprediction', function () {
    return view('prediction.demandprediction');
});
