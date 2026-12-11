<?php
namespace Tests;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
class TicketApiTest extends TestCase {
    use RefreshDatabase;
    public function createApplication() {
        $app = require __DIR__.'/../bootstrap/app.php';
        $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        if ($app['config']->get('database.default') !== 'mysql' || !str_ends_with((string)$app['config']->get('database.connections.mysql.database'),'_test')) throw new \RuntimeException('Use a disposable MySQL database ending in _test.');
        return $app;
    }
    private function token(string $email): string {
        $u = User::create(['name'=>'Test','email'=>$email,'password'=>Hash::make('Example-password-123')]);
        return $u->createToken('test')->plainTextToken;
    }
    public function test_unauthenticated_requests_are_rejected(): void { $this->getJson('/api/v1/tickets')->assertUnauthorized(); }
    public function test_register_login_logout(): void {
        $this->postJson('/api/v1/register',['name'=>'Test','email'=>'test@example.test','password'=>'Example-password-123'])->assertCreated();
        $this->postJson('/api/v1/login',['email'=>'test@example.test','password'=>'bad'])->assertUnprocessable();
        $token = $this->postJson('/api/v1/login',['email'=>'test@example.test','password'=>'Example-password-123'])->assertOk()->json('token');
        $this->withToken($token)->postJson('/api/v1/logout')->assertNoContent();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/tickets')->assertUnauthorized();
    }
    public function test_crud_filter_and_validation(): void {
        $this->withToken($this->token('owner@example.test'));
        $this->postJson('/api/v1/tickets',['subject'=>''])->assertUnprocessable();
        $id = $this->postJson('/api/v1/tickets',['subject'=>'Printer','description'=>'Offline','priority'=>'high'])->assertCreated()->json('data.id');
        $this->getJson("/api/v1/tickets/$id")->assertOk()->assertJsonPath('data.status','open');
        $this->patchJson("/api/v1/tickets/$id",['status'=>'invalid'])->assertUnprocessable();
        $this->patchJson("/api/v1/tickets/$id",['status'=>'closed'])->assertOk()->assertJsonPath('data.status','closed');
        $this->getJson('/api/v1/tickets?status=closed&per_page=1')->assertOk()->assertJsonPath('total',1);
        $this->getJson('/api/v1/tickets?status=open')->assertOk()->assertJsonPath('total',0);
        $this->deleteJson("/api/v1/tickets/$id")->assertNoContent();
        $this->getJson("/api/v1/tickets/$id")->assertNotFound();
    }
    public function test_other_users_cannot_read_modify_or_delete_ticket(): void {
        $a = $this->token('a@example.test'); $b = $this->token('b@example.test');
        $id = $this->withToken($a)->postJson('/api/v1/tickets',['subject'=>'Private','description'=>'Secret'])->assertCreated()->json('data.id');
        $this->app['auth']->forgetGuards();
        $this->withToken($b)->getJson('/api/v1/tickets')->assertOk()->assertJsonPath('total',0);
        $this->getJson("/api/v1/tickets/$id")->assertNotFound();
        $this->patchJson("/api/v1/tickets/$id",['status'=>'closed'])->assertNotFound();
        $this->deleteJson("/api/v1/tickets/$id")->assertNotFound();
        $this->assertDatabaseHas('tickets',['id'=>$id,'status'=>'open']);
    }
}
