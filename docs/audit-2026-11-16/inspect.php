<?php
// Read-only application inspection. Uses an isolated in-memory database.
$root = dirname(__DIR__, 2);
foreach (['APP_ENV'=>'testing', 'DB_CONNECTION'=>'sqlite', 'DB_DATABASE'=>':memory:', 'DB_URL'=>'', 'DATABASE_URL'=>'', 'CACHE_STORE'=>'array', 'SESSION_DRIVER'=>'array', 'MAIL_MAILER'=>'array', 'QUEUE_CONNECTION'=>'sync'] as $key=>$value) {
    putenv("$key=$value"); $_ENV[$key]=$value; $_SERVER[$key]=$value;
}
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$routes = app('router')->getRoutes();
$result = ['routes'=>count($routes), 'php_files'=>0, 'blade_files'=>0, 'missing_actions'=>[], 'missing_named_routes'=>[], 'missing_views'=>[], 'blade_errors'=>[], 'php_errors'=>[], 'missing_literal_assets'=>[]];
foreach ($routes as $route) {
    $action = $route->getActionName();
    if (str_contains($action, '@')) {
        [$class,$method] = explode('@', $action, 2);
        if (!method_exists($class,$method)) $result['missing_actions'][] = [$route->uri(),$action];
    }
}
foreach (['app','resources/views','routes','config','bootstrap','database','tests'] as $directory) {
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/'.$directory));
    foreach ($files as $file) {
        if (!$file->isFile() || $file->getExtension() !== 'php' || str_contains($file->getPathname(), 'Packages')) continue;
        $source = file_get_contents($file->getPathname());
        $result['php_files']++;
        $relative = str_replace('\\','/',substr($file->getPathname(),strlen($root)+1));
        if (!str_ends_with($relative,'.blade.php')) {
            try { token_get_all($source,TOKEN_PARSE); }
            catch (Throwable $e) { $result['php_errors'][]=[$relative,$e->getMessage()]; }
        }
        foreach (['route'=>"~(?<![a-zA-Z_])(?:route|to_route)\(\s*['\"]([^'\"]+)['\"]~", 'view'=>"~(?<![a-zA-Z_])view\(\s*['\"]([^'\"]+)['\"]~"] as $type=>$pattern) {
            preg_match_all($pattern,$source,$matches,PREG_OFFSET_CAPTURE);
            foreach ($matches[1] as [$name,$offset]) {
                $line=substr_count(substr($source,0,$offset),"\n")+1;
                if ($type==='route' && !$routes->getByName($name) && !str_contains(substr($source,max(0,$offset-40),40), '->route(')) $result['missing_named_routes'][]=[$relative,$line,$name];
                if ($type==='view' && !view()->exists($name)) $result['missing_views'][]=[$relative,$line,$name];
            }
        }
        if (str_ends_with($relative,'.blade.php')) {
            $result['blade_files']++;
            preg_match_all('~asset\(\s*[\'\"]([^\'\"]+)[\'\"]\s*\)~',$source,$assetMatches,PREG_OFFSET_CAPTURE);
            foreach ($assetMatches[1] as [$asset,$offset]) {
                if (!file_exists($root.'/public/'.$asset) && !str_contains($asset, '://')) $result['missing_literal_assets'][]=[$relative,substr_count(substr($source,0,$offset),"\n")+1,$asset];
            }
            try {
                $compiled=app('blade.compiler')->compileString($source);
                token_get_all($compiled,TOKEN_PARSE);
            } catch (Throwable $e) { $result['blade_errors'][]=[$relative,$e->getMessage()]; }
        }
    }
}
$lock=json_decode(file_get_contents($root.'/composer.lock'),true);
foreach ($lock['packages'] as $package) {
    if (in_array($package['name'],['laravel/framework','phpseclib/phpseclib','symfony/http-foundation','symfony/http-kernel','symfony/routing','symfony/yaml'],true)) $result['package_versions'][$package['name']]=$package['version'];
}
$app->make(Illuminate\Contracts\Http\Kernel::class);
$result['api_middleware_group']=app('router')->getMiddlewareGroups()['api']??[];
echo json_encode($result,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES),"\n";
