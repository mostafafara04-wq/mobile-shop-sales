<?php

namespace App\Http\Controllers;

use App\Models\SaleItem;
use Illuminate\Http\Request;

class SaleItemController extends Controller
{
    public function index()
    {
        $items = SaleItem::with(['sale', 'product'])->latest()->paginate(20);
        return view('sale_items.index', compact('items'));
    }
}
        