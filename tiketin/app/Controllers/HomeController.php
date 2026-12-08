<?php

namespace App\Controllers;

use App\Models\EventCategoryModel;
use App\Models\EventModel;

class HomeController extends BaseController
{
    public function index(): string
    {
        $events = new EventModel();

        return view('home/index', [
            'title'      => 'TIKETIN — Tiket acara favoritmu',
            'categories' => (new EventCategoryModel())->withEventCount(),
            'popular'    => $events->catalog(['sort' => 'popular'])->findAll(4),
            'latest'     => (new EventModel())->catalog([])->orderBy('events.created_at', 'DESC')->findAll(6),
        ]);
    }
}
