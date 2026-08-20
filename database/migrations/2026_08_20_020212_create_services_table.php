    <?php

    use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('xService', function (Blueprint $table) {
            $table->id('PMID');
            $table->string('ControlNo')->index();
            $table->date('FromDate');
            $table->date('ToDate');
            $table->string('DesigCode');
            $table->string('Designation');
            $table->string('StatCode');
            $table->string('Status');
            $table->string('OffCode');
            $table->string('Office');
            $table->string('BranCode');
            $table->string('Branch');
            $table->string('LVRemarks')->nullable();
            $table->decimal('RateDay', 12, 2);
            $table->decimal('RateMon', 12, 2);
            $table->decimal('RateYear', 12, 2);
            $table->date('SepData')->nullable();
            $table->string('SepCause')->nullable();
            $table->integer('AppCode');
            $table->string('DivCode');
            $table->string('Divisions');
            $table->string('SecCode');
            $table->string('Sections');
            $table->string('PlantCode')->nullable();
            $table->string('Renew')->nullable();
            $table->string('Grades');
            $table->string('Steps');
            $table->string('Charges')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('xService');
    }
};
