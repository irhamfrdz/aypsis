<?php

namespace App\Http\Controllers\Report;

class KasBatamController extends KasTruckController
{
    protected string $accountName = 'Bank BCA Batam - 168 0579 888';
    protected ?string $accountNumber = '1102.017';
    protected string $reportLabel = 'Kas Batam';
    protected string $routePrefix = 'report.kas-batam';
}
