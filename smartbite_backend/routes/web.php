<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('auth.login');
});

Route::get('/dashboard', function () {
    return view('home.managerhomepage');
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

Route::get('/menu/viewrecipe', function () {
    return view('menu.viewrecipe');
});

Route::get('/menu/viewmenuitem', function () {
    return view('menu.viewmenuitem');
});

Route::get('/menu/editmenuitem', function () {
    return view('menu.editmenuitem');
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

Route::get('/inventory/listsuppliers', function () {
    return view('inventory.listsuppliers');
});

Route::get('/inventory/editsupplier', function () {
    return view('inventory.editsupplier');
});

Route::get('/inventory/addsupplier', function () {
    return view('inventory.addsupplier');
});

Route::get('/prediction/demandprediction', function () {
    return view('prediction.demandprediction');
});
