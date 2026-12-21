<?php
namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Services\AssociationService;
use Illuminate\Http\Request;

class OrganisationChannelController extends Controller
{
    protected AssociationService $associationService;

    public function __construct(AssociationService $associationService)
    {
        $this->associationService = $associationService;
    }

    public function redeemAssociation(Request $request)
    {
        // Implementation for redeeming an association
        $association = $this->associationService->redeemAssociation($request->all());
        return response()->json($association);
    }

}