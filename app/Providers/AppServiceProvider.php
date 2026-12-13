<?php

namespace App\Providers;

use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
	public function boot(): void
	{
		ServeCommand::$passthroughVariables[] = 'PHP_INI_SCAN_DIR';
	}
}
