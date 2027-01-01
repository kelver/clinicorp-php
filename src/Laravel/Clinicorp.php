<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\Laravel;

use Illuminate\Support\Facades\Facade;
use Kelver\Clinicorp\Resources\AnalyticsResource;
use Kelver\Clinicorp\Resources\AppointmentsResource;
use Kelver\Clinicorp\Resources\BusinessesResource;
use Kelver\Clinicorp\Resources\CrmResource;
use Kelver\Clinicorp\Resources\EstimatesResource;
use Kelver\Clinicorp\Resources\FilesResource;
use Kelver\Clinicorp\Resources\FinancialResource;
use Kelver\Clinicorp\Resources\FranchiseResource;
use Kelver\Clinicorp\Resources\GroupsResource;
use Kelver\Clinicorp\Resources\MigrationsResource;
use Kelver\Clinicorp\Resources\OperationalResource;
use Kelver\Clinicorp\Resources\PatientsResource;
use Kelver\Clinicorp\Resources\PaymentsResource;
use Kelver\Clinicorp\Resources\ProceduresResource;
use Kelver\Clinicorp\Resources\ProductsResource;
use Kelver\Clinicorp\Resources\ProfessionalsResource;
use Kelver\Clinicorp\Resources\SalesResource;
use Kelver\Clinicorp\Resources\UsersResource;

/**
 * @see \Kelver\Clinicorp\ClinicorpClient
 *
 * @method static AnalyticsResource analytics()
 * @method static AppointmentsResource appointments()
 * @method static BusinessesResource businesses()
 * @method static CrmResource crm()
 * @method static EstimatesResource estimates()
 * @method static FilesResource files()
 * @method static FinancialResource financial()
 * @method static FranchiseResource franchise()
 * @method static GroupsResource groups()
 * @method static MigrationsResource migrations()
 * @method static OperationalResource operational()
 * @method static PatientsResource patients()
 * @method static PaymentsResource payments()
 * @method static ProceduresResource procedures()
 * @method static ProductsResource products()
 * @method static ProfessionalsResource professionals()
 * @method static SalesResource sales()
 * @method static UsersResource users()
 */
final class Clinicorp extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'clinicorp';
    }
}
