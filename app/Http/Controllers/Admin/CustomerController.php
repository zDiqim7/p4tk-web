<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;

class CustomerController extends Controller
{
    public function index(): View
    {
        return view('admin.customers.index', [
            'customers' => User::query()
                ->where('is_admin', false)
                ->whereHas('orders')
                ->withCount('orders')
                ->withMax('orders', 'created_at')
                ->orderByDesc('orders_max_created_at')
                ->paginate(20),
        ]);
    }
}
