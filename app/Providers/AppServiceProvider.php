<?php

namespace App\Providers;

use App\Support\Money;
use App\Support\Status;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $tz = config('guesthouse.timezone', 'Africa/Porto-Novo');
        config(['app.timezone' => $tz]);
        date_default_timezone_set($tz);
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Permissions : contrôlées côté serveur via Gate / middleware "can:xxx" / @can dans les vues.
        Gate::before(function ($user, string $ability) {
            return $user->hasPermission($ability) ? true : null;
        });

        Blade::directive('money', fn ($e) => "<?php echo e(\\App\\Support\\Money::fmt({$e})); ?>");
        Blade::directive('status', fn ($e) => "<?php \$__s = {$e}; echo '<span class=\"badge bg-'.\\App\\Support\\Status::color(\$__s).'-lt\">'.e(\\App\\Support\\Status::label(\$__s)).'</span>'; ?>");
        Blade::directive('pm', fn ($e) => "<?php echo e(\\App\\Support\\Status::method({$e})); ?>");
    }
}
