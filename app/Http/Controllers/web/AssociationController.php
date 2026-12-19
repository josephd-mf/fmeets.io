<?php
namespace App\Http\Controllers\web;

use App\Http\Controllers\Controller;
use App\Services\AssociationService;
use App\Services\OrganisationService;
use App\Services\UserService;
use Illuminate\Http\Request;

class AssociationController extends Controller
{
    public function createTestAssociation(UserService $userService, OrganisationService $organisationService, AssociationService $associationService)
    {
        // Implementation for creating a test association
        $user = $userService->show(1);
        $organisation = $organisationService->show(1);
        $association = $associationService->createAssociation([], $organisation, $user);
        return response()->json($association);
    }
}