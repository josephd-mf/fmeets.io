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
        $data = $request->validate([
            'code' => ['required', 'string'],
            'platform' => ['required', 'string', 'max:30'],
            'external_id' => ['required', 'string', 'max:100'],
        ]);

        $association = $this->associationService->redeemAssociation(
            $data['code'],
            $data['platform'],
            $data['external_id']
        );
        return response()->json($association);
    }

    public function unlinkAssociation(Request $request)
    {
        $data = $request->validate([
            'external_id' => ['required', 'string', 'max:100'],
        ]);

        abort_unless($this->associationService->unlinkAssociation($data['external_id']), 404, 'The channel was not found.');

        return response()->noContent();
    }

}