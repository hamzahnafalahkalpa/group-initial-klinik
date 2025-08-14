<?php

namespace Klinik\GroupInitialKlinik\Providers;

use Exception;
use Illuminate\Foundation\Http\Kernel;
use Hanafalah\LaravelSupport\{
    Concerns\NowYouSeeMe,
    Supports\PathRegistry
};
use Illuminate\Support\Str;
use Klinik\GroupInitialKlinik\{
    GroupInitialKlinik,
    Contracts,
    Facades
};
use Hanafalah\LaravelSupport\Middlewares\PayloadMonitoring;

class GroupInitialKlinikServiceProvider extends GroupInitialKlinikEnvironment
{
    use NowYouSeeMe;

    public function register()
    {
        $this->registerMainClass(GroupInitialKlinik::class,false)
             ->registerCommandService(CommandServiceProvider::class)
             ->registerServices(function(){
                 $this->binds([
                    Contracts\GroupInitialKlinik::class => function(){
                        return new GroupInitialKlinik;
                    },
                    //WorkspaceDTO\WorkspaceSettingData::class => WorkspaceSettingData::class
                ]);
            });
    }

    public function boot(Kernel $kernel){
        $kernel->pushMiddleware(PayloadMonitoring::class);
        $this->app->booted(function(){
            $model = Facades\GroupInitialKlinik::myModel($this->TenantModel()->find(GroupInitialKlinik::ID));
            if (isset($model)){
                tenancy()->initialize(GroupInitialKlinik::ID);
                $tenant = tenancy()->tenant;
                $tenant->save();
    
                $config_name = Str::kebab($model->name);
    
                // codes that will be run after the package booted
                $this->registers([
                    '*',
                    'Config' => function() {
                        $this->__config_group_initial_klinik = config('group-initial-klinik');
                    },
                    'Provider' => function() use ($model,$config_name){
                        $this->bootedRegisters($model->packages, $config_name, __DIR__.'/../'.$this->__config_group_initial_klinik['libs']['migration'] ?? 'Migrations');
                        $this->registerOverideConfig($config_name,__DIR__.'/../'.$this->__config_group_initial_klinik['libs']['config']);
                    },
                    'Model', 'Database'
                ]);
                $this->autoBinds();
                $this->registerRouteService(RouteServiceProvider::class);
    
                $this->app->singleton(PathRegistry::class, function () {
                    $registry = new PathRegistry();
    
                    $config = config("group-initial-klinik");
                    foreach ($config['libs'] as $key => $lib) $registry->set($key, 'groups'.$lib);
                    return $registry;
                });
            }
        });
    }
}
