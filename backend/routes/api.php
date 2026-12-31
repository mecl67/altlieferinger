<?php

use App\Http\Controllers\ContentController as C;
use Illuminate\Support\Facades\Route;

Route::get('/resolve', [C::class, 'resolve']);
Route::get('/site', [C::class, 'site']);
Route::get('/menus/{key}', [C::class, 'menu']);
Route::get('/overviews', [C::class, 'overviews']);
Route::get('/categories', [C::class, 'categories']);
Route::get('/authors', [C::class, 'authors']);
Route::get('/articles', [C::class, 'articles']);
Route::get('/articles/legacy/{legacyId}', [C::class, 'legacyArticle'])->whereNumber('legacyId');
Route::get('/articles/{id}', [C::class, 'article'])->whereNumber('id');
Route::get('/galleries', [C::class, 'galleries']);
Route::get('/galleries/{id}', [C::class, 'gallery'])->whereNumber('id');
Route::get('/events', [C::class, 'events']);
Route::get('/events.ics', [C::class, 'ics']);
Route::get('/events/{id}', [C::class, 'event'])->whereNumber('id');
Route::get('/sitemap', [C::class, 'sitemap']);
