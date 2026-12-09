<?php

namespace App\Http\Controllers;

use App\Support\CurrentActor;
use App\Support\ProfilePresenter;
use Illuminate\Http\JsonResponse;

/**
 * "My Profile": satu endpoint baca-saja per role, masing-masing membaca
 * pengguna yang sedang masuk lewat CurrentActor.
 */
class ProfileController extends Controller
{
    public function requester(): JsonResponse
    {
        return response()->json(ProfilePresenter::present(CurrentActor::requester()));
    }

    public function verificator(): JsonResponse
    {
        return response()->json(ProfilePresenter::present(CurrentActor::verificator()));
    }

    public function approver(): JsonResponse
    {
        return response()->json(ProfilePresenter::present(CurrentActor::approver()));
    }

    public function support(): JsonResponse
    {
        return response()->json(ProfilePresenter::present(CurrentActor::support()));
    }

    public function admin(): JsonResponse
    {
        return response()->json(ProfilePresenter::present(CurrentActor::admin()));
    }
}
