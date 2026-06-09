<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

class LoginController extends Controller
{

    private string $urlApi;

    public function __construct()
    {
        $this->urlApi = config('app.url_api');
    }

    public function login(Request $request)
    {
        $usuario = $request->usuario;
        $password = $request->password;
        $res = Auth::attempt(['usuario' => $usuario, 'password' => $password, 'acceso' => 1]);
        if ($res) {
            return response()->JSON([
                'user' => Auth::user(),
            ], 200);
        }

        return response()->JSON([], 401);
    }

    public function inicia_por_facial(Request $request)
    {
        $usuario = $request->usuario;
        $user = User::where("usuario", $usuario)->get()->first();
        if ($user) {
            Auth::login($user);
            return response()->JSON([
                'user' => Auth::user(),
            ], 200);
        }
        return response()->JSON([], 401);
    }

    public function logout()
    {
        Auth::logout();
        return response()->JSON(['code' => 204], 204);
    }

    public function login_facial(Request $request)
    {
        try {
            $accion = $request->accion;

            $url = $this->urlApi . "/login_facial";
            if ($accion == 'dedos') {
                $url = $this->urlApi . "/emotion";
            }

            Log::debug($url);
            // ENVIAR A FASTAPI
            $response = Http::timeout(10)
                ->post(
                    $url,
                    [
                        "frame" => $request->frame,
                        "usuario" => $request->usuario
                    ]
                );
            // ERROR API
            if ($response->failed()) {
                Log::error("
                        Error FastAPI:
                        {$response->body()}
                    ");
            }
            $resultado = $response->json();

            return response()->JSON($resultado);
            // Log::debug($resultado);
        } catch (\Exception $e) {

            Log::error($e->getMessage());
        }
    }
}
