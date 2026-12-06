<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\NotImplementedException;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @throws NotImplementedException
     */
    public function index(): never
    {
        throw new NotImplementedException;
    }

    /**
     * Store a newly created resource in storage.
     *
     * @throws NotImplementedException
     */
    public function store(Request $request): never
    {
        throw new NotImplementedException;
    }

    /**
     * Display the specified resource.
     *
     * @throws NotImplementedException
     */
    public function show(string $id): never
    {
        throw new NotImplementedException;
    }

    /**
     * Update the specified resource in storage.
     *
     * @throws NotImplementedException
     */
    public function update(Request $request, string $id): never
    {
        throw new NotImplementedException;
    }

    /**
     * Remove the specified resource from storage.
     *
     * @throws NotImplementedException
     */
    public function destroy(string $id): never
    {
        throw new NotImplementedException;
    }
}
