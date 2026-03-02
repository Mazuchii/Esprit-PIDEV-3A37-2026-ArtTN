<?php

namespace App;

use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;

class Kernel extends BaseKernel
{
    use MicroKernelTrait;

    public function boot(): void
    {
        // Load environment variables from .env file
        $this->loadEnvironmentVariables();
        
        parent::boot();
    }

    private function loadEnvironmentVariables(): void
    {
        // Load the bootstrap file which handles .env loading
        if (file_exists($this->getProjectDir() . '/config/bootstrap.php')) {
            require_once $this->getProjectDir() . '/config/bootstrap.php';
        }
    }
}
