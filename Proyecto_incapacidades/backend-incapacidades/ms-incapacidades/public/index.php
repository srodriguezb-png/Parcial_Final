
<?php

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../app/Config/Database.php';

use Slim\Factory\AppFactory;

$app = AppFactory::create();

$app->setBasePath('/Parcial_Final/Proyecto_incapacidades/backend-incapacidades/ms-incapacidades/public');

$app->addBodyParsingMiddleware();
$app->addRoutingMiddleware();
$app->addErrorMiddleware(true, true, true);

require __DIR__ . '/../app/Routes/incapacidades.php';

$app->run();
