<?php

namespace Tests;

use App\Models\User;
use Facebook\WebDriver\Chrome\ChromeOptions;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Laravel\Dusk\TestCase as BaseTestCase;
use PHPUnit\Framework\Attributes\BeforeClass;
use Spatie\Permission\Models\Role;

abstract class DuskTestCase extends BaseTestCase
{
    /**
     * Prepare for Dusk test execution.
     */
    #[BeforeClass]
    public static function prepare(): void
    {
        if (! static::runningInSail()) {
            // No ambiente Docker, o Selenium está em outro container
            // Não precisa iniciar o ChromeDriver local
        }
    }

    /**
     * Create the RemoteWebDriver instance.
     */
    protected function driver(): RemoteWebDriver
    {
        $options = (new ChromeOptions)->addArguments([
            '--disable-gpu',
            '--disable-dev-shm-usage',
            '--no-sandbox',
            '--window-size=1920,1080',
            '--lang=pt-BR',
        ]);

        return RemoteWebDriver::create(
            $_ENV['DUSK_DRIVER_URL'] ?? env('DUSK_DRIVER_URL', 'http://selenium:4444/wd/hub'),
            DesiredCapabilities::chrome()->setCapability(
                ChromeOptions::CAPABILITY,
                $options
            )
        );
    }

    /**
     * Cria um usuário admin com setor STL para testes.
     * As roles necessárias são criadas automaticamente.
     */
    protected function createAdminUser(): User
    {
        $this->ensureRolesExist();

        $user = User::factory()->create([
            'name' => 'Admin Teste',
            'email' => 'admin@teste.usp.br',
            'setor' => 'STL',
            'codpes' => 999999,
        ]);
        $user->assignRole('admin');

        return $user;
    }

    /**
     * Garante que as roles do sistema existam.
     */
    protected function ensureRolesExist(): void
    {
        foreach (['admin', 'stl', 'sau', 'pcd', 'oficina'] as $role) {
            if (! Role::where('name', $role)->exists()) {
                Role::create(['name' => $role]);
            }
        }

        // Cria as permissões padrão do Senha Única (guard: senhaunica) para evitar erros no Spatie
        (new User)->criarPermissoesPadrao();
    }

    /**
     * Cria um usuário comum com setor específico para testes.
     */
    protected function createSectorUser(string $setor = 'STL'): User
    {
        $this->ensureRolesExist();

        $user = User::factory()->create([
            'name' => "Usuário {$setor}",
            'email' => "{$setor}@teste.usp.br",
            'setor' => $setor,
            'codpes' => random_int(100000, 999998),
        ]);

        return $user;
    }
}
