<?php

namespace Tests\Feature;

use App\Http\Controllers\ProductController;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class OperationalRoutesAuthorizationTest extends TestCase
{
    /** @return array<string, array{string}> */
    public static function operationalReadRoutes(): array
    {
        return [
            'products' => ['/products'],
            'sales' => ['/sales'],
            'sales history' => ['/sales/all'],
            'sale items' => ['/sale-items'],
            'repairs' => ['/repairs'],
            'payments' => ['/payments'],
            'suppliers' => ['/suppliers'],
            'purchases' => ['/purchases'],
            'supplier payments' => ['/supplier_payments'],
            'customers API' => ['/api/customers'],
            'customer repairs API' => ['/api/customers/1/repairs'],
            'products API' => ['/api/products'],
            'suppliers API' => ['/api/suppliers'],
            'supplier purchases API' => ['/api/suppliers/1/purchases'],
        ];
    }

    /** @return array<string, array{string, string}> */
    public static function operationalWriteRoutes(): array
    {
        return [
            'product create' => ['POST', '/products'],
            'product update' => ['PUT', '/products/1'],
            'product delete' => ['DELETE', '/products/1'],
            'sale create' => ['POST', '/sales'],
            'repair create' => ['POST', '/repairs'],
            'repair status update' => ['POST', '/repairs/1/status'],
            'repair rejection' => ['POST', '/repairs/1/reject'],
            'repair item create' => ['POST', '/repairs/1/items'],
            'repair item delete' => ['DELETE', '/repair-items/1'],
            'payment create' => ['POST', '/payments'],
            'payment update' => ['PUT', '/payments/1'],
            'payment delete' => ['DELETE', '/payments/1'],
            'supplier create' => ['POST', '/suppliers'],
            'supplier update' => ['PUT', '/suppliers/1'],
            'supplier delete' => ['DELETE', '/suppliers/1'],
            'purchase create' => ['POST', '/purchases'],
            'purchase update' => ['PUT', '/purchases/1'],
            'purchase delete' => ['DELETE', '/purchases/1'],
            'purchase item delete' => ['DELETE', '/purchase-items/1'],
            'supplier payment create' => ['POST', '/supplier_payments'],
            'supplier payment update' => ['PUT', '/supplier_payments/1'],
            'supplier payment delete' => ['DELETE', '/supplier_payments/1'],
        ];
    }

    #[DataProvider('operationalReadRoutes')]
    public function test_guest_is_redirected_from_operational_read_routes(string $uri): void
    {
        $this->get($uri)->assertRedirect(route('login'));
    }

    #[DataProvider('operationalWriteRoutes')]
    public function test_guest_cannot_execute_operational_write_routes(string $method, string $uri): void
    {
        $this->call($method, $uri)->assertRedirect(route('login'));
    }

    public function test_operational_routes_have_auth_middleware(): void
    {
        foreach (Route::getRoutes() as $route) {
            if ($this->isOperationalRoute($route->uri())) {
                $this->assertContains('auth', $route->gatherMiddleware(), $route->uri());
            }
        }
    }

    public function test_authenticated_user_can_reach_an_operational_controller(): void
    {
        $controller = \Mockery::mock(ProductController::class);
        $controller->shouldReceive('index')->once()->andReturn(response('authorized'));
        $this->app->instance(ProductController::class, $controller);

        $user = new User();
        $user->forceFill(['id' => 1, 'name' => 'QA User', 'email' => 'qa@example.test']);

        $this->actingAs($user)->get('/products')
            ->assertOk()
            ->assertSeeText('authorized');
    }

    public function test_public_home_and_authentication_screens_remain_available(): void
    {
        $this->get('/')->assertOk();
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
        $this->get('/forgot-password')->assertOk();
        $this->get('/reset-password/example-token')->assertOk();
    }

    public function test_login_and_registration_post_routes_remain_in_the_guest_group(): void
    {
        foreach (['login', 'register', 'password.email', 'password.store'] as $routeName) {
            $route = Route::getRoutes()->getByName($routeName);

            $this->assertNotNull($route, "Expected the [{$routeName}] route to remain registered.");
            $this->assertContains('guest', $route->gatherMiddleware(), "Expected [{$routeName}] to remain available to guests.");
        }
    }

    private function isOperationalRoute(string $uri): bool
    {
        return preg_match('#^(api/(products|customers|suppliers)(/|$)|sales(/|$)|sale-items$|products(/|$)|repairs(/|$)|repair-items(/|$)|payments(/|$)|suppliers(/|$)|purchases(/|$)|purchase-items(/|$)|supplier_payments(/|$)|customers(/|$))#', $uri) === 1;
    }
}
