<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

abstract class ApiController extends Controller {

    /** 
     * Return successful response
    */
    
    protected function success(  
        mixed $data = null,
        string $message = 'Success',
        int $status = 200
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data            
        ], $status);
    }

    /** 
     * Return successful resource creation
    */

    protected function created(  
        mixed $data = null,
        string $message = 'Resource Created',
        int $status = 201
    ): JsonResponse {
        return $this->success($message, $data, $status);
    }

    /** 
     * Return empty successful response
    */

    protected function noContent(  
        mixed $data = null,
        string $message = 'Resource Created',
        int $status = 204
    ): JsonResponse {
        json(null, $status);
    }

    /**
     * Return client error
     */

     protected function error( 
        string $message = 'An error occured',
        int $status = 400,
        mixed $errors
    ): JsonResponse {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => $errors           
        ], $status);
    }

   /**
     * Return a not found response.
     */

     protected function notFound( 
        string $message = 'Resource not found',
        int $status = 404   
    ): JsonResponse {
        return this->error($message, $status);
    }

    /**
     * Return an unauthorised response.
     */

     protected function unauthorized( 
        string $message = 'Unauthorized',
        int $status = 401   
    ): JsonResponse {
        return this->error($message, $status);
    }

     /**
     * Return a forbidden response.
     */

     protected function forbidden( 
        string $message = 'Forbidden',
        int $status = 403   
    ): JsonResponse {
        return this->error($message, $status);
    }

}