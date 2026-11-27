<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\StockMovementController;
use App\Http\Controllers\Api\ProductImportController;
use App\Http\Controllers\Api\BatchStockOutController;
use App\Http\Controllers\Api\ExpenseController;
use App\Http\Controllers\Api\ProfitLossController;
use App\Http\Controllers\Api\LaunchFundController;

Route::get('/products/{product}/movements', [StockMovementController::class, 'index'])->middleware('auth:sanctum');
Route::post('/products/{product}/stock-out', [StockMovementController::class, 'stockOut'])->middleware('auth:sanctum');
Route::get('/user', function (Request $request) {return $request->user();})->middleware('auth:sanctum');
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
Route::post('/products', [ProductController::class, 'store'])->middleware('auth:sanctum');
Route::get('/products', [ProductController::class, 'index'])->middleware('auth:sanctum');
Route::get('/products/{product}', [ProductController::class, 'show'])->middleware('auth:sanctum');
Route::put('/products/{product}', [ProductController::class, 'update'])->middleware('auth:sanctum');
Route::get('/categories', [\App\Http\Controllers\Api\CategoryController::class, 'index'])->middleware('auth:sanctum');
Route::get('/categories', [\App\Http\Controllers\Api\CategoryController::class, 'index'])->middleware('auth:sanctum');
Route::delete('/products/{product}', [\App\Http\Controllers\Api\ProductController::class, 'destroy'])->middleware('auth:sanctum');
Route::post('/products/{product}/stock-in', [\App\Http\Controllers\Api\StockMovementController::class, 'stockIn'])->middleware('auth:sanctum');
Route::post('/products/import/preview', [ProductImportController::class, 'preview'])->middleware('auth:sanctum');
Route::post('/products/import', [ProductImportController::class, 'store'])->middleware('auth:sanctum');
Route::post('/stock-out/batch', [BatchStockOutController::class, 'store'])->middleware('auth:sanctum');
Route::get('/expenses', [ExpenseController::class, 'index'])->middleware('auth:sanctum');
Route::post('/expenses', [ExpenseController::class, 'store'])->middleware('auth:sanctum');
Route::put('/expenses/{expense}', [ExpenseController::class, 'update'])->middleware('auth:sanctum');
Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy'])->middleware('auth:sanctum');
Route::get('/profit-loss', ProfitLossController::class)->middleware('auth:sanctum');
Route::get('/launch-fund', [LaunchFundController::class, 'show'])->middleware('auth:sanctum');
Route::put('/launch-fund', [LaunchFundController::class, 'update'])->middleware('auth:sanctum');
Route::post('/launch-fund/contributions', [LaunchFundController::class, 'saveContribution'])->middleware('auth:sanctum');
Route::delete('/launch-fund/contributions/{month}', [LaunchFundController::class, 'deleteContribution'])->middleware('auth:sanctum');