<?php

namespace Database\Seeders;

use App\Models\SalarySchedule;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SalaryScheduleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $datasets = $this->getData();

        $rows = [];
        foreach ($datasets as $data) {
            $status = strtoupper(trim($data['employee_status']));
            $tranche = $data['tranche'] !== null ? (int) $data['tranche'] : null;
            $effectivityDate = $data['effectivity_date'];
            $issuanceReference = $data['issuance_reference'] ?? null;

            foreach ($data['salary_schedules'] as $schedule) {
                $grade = $schedule['salary_grade'];

                for ($step = 1; $step <= 8; $step++) {
                    $salary = $schedule['step' . $step] ?? null;
                    if ($salary === null) {
                        continue;
                    }

                    $rows[] = [
                        'Status' => $status,
                        'Grade' => $grade,
                        'Steps' => (string) $step,
                        'Salary' => (float) $salary,
                        'Tranche' => $tranche,
                        'EffectivityDate' => $effectivityDate,
                        'IssuanceReference' => $issuanceReference,
                    ];
                }
            }
        }

        foreach (array_chunk($rows, 100) as $chunk) {
            SalarySchedule::insert($chunk);
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getData(): array
    {
        return [
            [
                'tranche' => null,
                'effectivity_date' => null,
                'employee_status' => 'REGULAR:ELECTIVE:CO-TERMINOUS:APPOINTED:TEMPORARY',
                'salary_schedules' => [
                    ['salary_grade' => '1', 'step1' => 14634.00, 'step2' => 14730.00, 'step3' => 14849.00, 'step4' => 14968.00, 'step5' => 15089.00, 'step6' => 15211.00, 'step7' => 15333.00, 'step8' => 15456.00],
                    ['salary_grade' => '2', 'step1' => 15522.00, 'step2' => 15636.00, 'step3' => 15752.00, 'step4' => 15869.00, 'step5' => 15986.00, 'step6' => 16103.00, 'step7' => 16223.00, 'step8' => 16342.00],
                    ['salary_grade' => '3', 'step1' => 16486.00, 'step2' => 16610.00, 'step3' => 16732.00, 'step4' => 16856.00, 'step5' => 16982.00, 'step6' => 17106.00, 'step7' => 17234.00, 'step8' => 17360.00],
                    ['salary_grade' => '4', 'step1' => 17506.00, 'step2' => 17636.00, 'step3' => 17767.00, 'step4' => 17898.00, 'step5' => 18031.00, 'step6' => 18163.00, 'step7' => 18298.00, 'step8' => 18433.00],
                    ['salary_grade' => '5', 'step1' => 18581.00, 'step2' => 18720.00, 'step3' => 18858.00, 'step4' => 18998.00, 'step5' => 19137.00, 'step6' => 19280.00, 'step7' => 19423.00, 'step8' => 19565.00],
                    ['salary_grade' => '6', 'step1' => 19716.00, 'step2' => 19862.00, 'step3' => 20009.00, 'step4' => 20158.00, 'step5' => 20307.00, 'step6' => 20456.00, 'step7' => 20609.00, 'step8' => 20761.00],
                    ['salary_grade' => '7', 'step1' => 20914.00, 'step2' => 21069.00, 'step3' => 21224.00, 'step4' => 21382.00, 'step5' => 21539.00, 'step6' => 21699.00, 'step7' => 21859.00, 'step8' => 22022.00],
                    ['salary_grade' => '8', 'step1' => 22423.00, 'step2' => 22627.00, 'step3' => 22832.00, 'step4' => 23038.00, 'step5' => 23246.00, 'step6' => 23456.00, 'step7' => 23668.00, 'step8' => 23883.00],
                    ['salary_grade' => '9', 'step1' => 24329.00, 'step2' => 24523.00, 'step3' => 24720.00, 'step4' => 24917.00, 'step5' => 25117.00, 'step6' => 25318.00, 'step7' => 25521.00, 'step8' => 25725.00],
                    ['salary_grade' => '10', 'step1' => 26917.00, 'step2' => 27131.00, 'step3' => 27347.00, 'step4' => 27565.00, 'step5' => 27786.00, 'step6' => 28007.00, 'step7' => 28230.00, 'step8' => 28456.00],
                    ['salary_grade' => '11', 'step1' => 31705.00, 'step2' => 31820.00, 'step3' => 32109.00, 'step4' => 32401.00, 'step5' => 32697.00, 'step6' => 32998.00, 'step7' => 33302.00, 'step8' => 33611.00],
                    ['salary_grade' => '12', 'step1' => 33947.00, 'step2' => 34069.00, 'step3' => 34357.00, 'step4' => 34648.00, 'step5' => 34943.00, 'step6' => 35242.00, 'step7' => 35544.00, 'step8' => 35850.00],
                    ['salary_grade' => '13', 'step1' => 36125.00, 'step2' => 36283.00, 'step3' => 36599.00, 'step4' => 36919.00, 'step5' => 37244.00, 'step6' => 37572.00, 'step7' => 37904.00, 'step8' => 38241.00],
                    ['salary_grade' => '14', 'step1' => 38764.00, 'step2' => 39141.00, 'step3' => 39523.00, 'step4' => 39910.00, 'step5' => 40300.00, 'step6' => 40696.00, 'step7' => 41097.00, 'step8' => 41503.00],
                    ['salary_grade' => '15', 'step1' => 42178.00, 'step2' => 42594.00, 'step3' => 43015.00, 'step4' => 43442.00, 'step5' => 43874.00, 'step6' => 44310.00, 'step7' => 44753.00, 'step8' => 45202.00],
                    ['salary_grade' => '16', 'step1' => 45694.00, 'step2' => 46152.00, 'step3' => 46615.00, 'step4' => 47084.00, 'step5' => 47559.00, 'step6' => 48040.00, 'step7' => 48528.00, 'step8' => 49020.00],
                    ['salary_grade' => '17', 'step1' => 49562.00, 'step2' => 50066.00, 'step3' => 50576.00, 'step4' => 51092.00, 'step5' => 51614.00, 'step6' => 52144.00, 'step7' => 52678.00, 'step8' => 53221.00],
                    ['salary_grade' => '18', 'step1' => 53818.00, 'step2' => 54371.00, 'step3' => 54933.00, 'step4' => 55499.00, 'step5' => 56075.00, 'step6' => 56657.00, 'step7' => 57246.00, 'step8' => 57842.00],
                    ['salary_grade' => '19', 'step1' => 59153.00, 'step2' => 59966.00, 'step3' => 60793.00, 'step4' => 61632.00, 'step5' => 62486.00, 'step6' => 63353.00, 'step7' => 64236.00, 'step8' => 65132.00],
                    ['salary_grade' => '20', 'step1' => 66052.00, 'step2' => 66970.00, 'step3' => 67904.00, 'step4' => 68853.00, 'step5' => 69818.00, 'step6' => 70772.00, 'step7' => 71727.00, 'step8' => 72671.00],
                    ['salary_grade' => '21', 'step1' => 73303.00, 'step2' => 74337.00, 'step3' => 75388.00, 'step4' => 76456.00, 'step5' => 77542.00, 'step6' => 78645.00, 'step7' => 79692.00, 'step8' => 80831.00],
                    ['salary_grade' => '22', 'step1' => 81796.00, 'step2' => 82963.00, 'step3' => 84151.00, 'step4' => 85356.00, 'step5' => 86582.00, 'step6' => 87746.00, 'step7' => 89011.00, 'step8' => 90295.00],
                    ['salary_grade' => '23', 'step1' => 91306.00, 'step2' => 92622.00, 'step3' => 93962.00, 'step4' => 95330.00, 'step5' => 96823.00, 'step6' => 98341.00, 'step7' => 99883.00, 'step8' => 101318.00],
                    ['salary_grade' => '24', 'step1' => 102603.00, 'step2' => 104209.00, 'step3' => 105841.00, 'step4' => 107500.00, 'step5' => 109185.00, 'step6' => 110898.00, 'step7' => 112533.00, 'step8' => 114301.00],
                    ['salary_grade' => '25', 'step1' => 116643.00, 'step2' => 118469.00, 'step3' => 120326.00, 'step4' => 122212.00, 'step5' => 124131.00, 'step6' => 126079.00, 'step7' => 128061.00, 'step8' => 130073.00],
                    ['salary_grade' => '26', 'step1' => 131807.00, 'step2' => 133870.00, 'step3' => 135968.00, 'step4' => 138100.00, 'step5' => 140268.00, 'step6' => 142469.00, 'step7' => 144707.00, 'step8' => 146983.00],
                    ['salary_grade' => '27', 'step1' => 148940.00, 'step2' => 151273.00, 'step3' => 153644.00, 'step4' => 155906.00, 'step5' => 158353.00, 'step6' => 160235.00, 'step7' => 162752.00, 'step8' => 165310.00],
                    ['salary_grade' => '28', 'step1' => 167129.00, 'step2' => 169752.00, 'step3' => 172418.00, 'step4' => 174797.00, 'step5' => 177545.00, 'step6' => 180339.00, 'step7' => 182660.00, 'step8' => 185537.00],
                    ['salary_grade' => '29', 'step1' => 187531.00, 'step2' => 190482.00, 'step3' => 193480.00, 'step4' => 196528.00, 'step5' => 199624.00, 'step6' => 202005.00, 'step7' => 205191.00, 'step8' => 208430.00],
                    ['salary_grade' => '30', 'step1' => 210718.00, 'step2' => 214038.00, 'step3' => 217207.00, 'step4' => 220425.00, 'step5' => 223691.00, 'step6' => 227224.00, 'step7' => 230595.00, 'step8' => 234240.00],
                ],
            ],
            [
                'tranche' => null,
                'effectivity_date' => null,
                'employee_status' => 'CASUAL',
                'salary_schedules' => [
                    ['salary_grade' => 'C3', 'step1' => 16478.00, 'step2' => 0.00, 'step3' => 0.00, 'step4' => 0.00, 'step5' => 0.00, 'step6' => 0.00, 'step7' => 0.00, 'step8' => 0.00],
                    ['salary_grade' => 'C4', 'step1' => 17490.00, 'step2' => 0.00, 'step3' => 0.00, 'step4' => 0.00, 'step5' => 0.00, 'step6' => 0.00, 'step7' => 0.00, 'step8' => 0.00],
                    ['salary_grade' => 'C6', 'step1' => 19712.00, 'step2' => 0.00, 'step3' => 0.00, 'step4' => 0.00, 'step5' => 0.00, 'step6' => 0.00, 'step7' => 0.00, 'step8' => 0.00],
                    ['salary_grade' => 'C8', 'step1' => 22418.00, 'step2' => 0.00, 'step3' => 0.00, 'step4' => 0.00, 'step5' => 0.00, 'step6' => 0.00, 'step7' => 0.00, 'step8' => 0.00],
                    ['salary_grade' => 'C9', 'step1' => 24310.00, 'step2' => 0.00, 'step3' => 0.00, 'step4' => 0.00, 'step5' => 0.00, 'step6' => 0.00, 'step7' => 0.00, 'step8' => 0.00],
                    ['salary_grade' => 'C1', 'step1' => 26906.00, 'step2' => 0.00, 'step3' => 0.00, 'step4' => 0.00, 'step5' => 0.00, 'step6' => 0.00, 'step7' => 0.00, 'step8' => 0.00],
                    ['salary_grade' => 'D1', 'step1' => 31702.00, 'step2' => 0.00, 'step3' => 0.00, 'step4' => 0.00, 'step5' => 0.00, 'step6' => 0.00, 'step7' => 0.00, 'step8' => 0.00],
                    ['salary_grade' => 'D2', 'step1' => 33946.00, 'step2' => 0.00, 'step3' => 0.00, 'step4' => 0.00, 'step5' => 0.00, 'step6' => 0.00, 'step7' => 0.00, 'step8' => 0.00],
                    ['salary_grade' => 'D4', 'step1' => 38764.00, 'step2' => 0.00, 'step3' => 0.00, 'step4' => 0.00, 'step5' => 0.00, 'step6' => 0.00, 'step7' => 0.00, 'step8' => 0.00],
                    ['salary_grade' => 'D5', 'step1' => 42174.00, 'step2' => 0.00, 'step3' => 0.00, 'step4' => 0.00, 'step5' => 0.00, 'step6' => 0.00, 'step7' => 0.00, 'step8' => 0.00],
                    ['salary_grade' => 'D7', 'step1' => 49544.00, 'step2' => 0.00, 'step3' => 0.00, 'step4' => 0.00, 'step5' => 0.00, 'step6' => 0.00, 'step7' => 0.00, 'step8' => 0.00],
                    ['salary_grade' => 'D8', 'step1' => 53812.00, 'step2' => 0.00, 'step3' => 0.00, 'step4' => 0.00, 'step5' => 0.00, 'step6' => 0.00, 'step7' => 0.00, 'step8' => 0.00],
                    ['salary_grade' => 'D9', 'step1' => 59136.00, 'step2' => 0.00, 'step3' => 0.00, 'step4' => 0.00, 'step5' => 0.00, 'step6' => 0.00, 'step7' => 0.00, 'step8' => 0.00],
                    ['salary_grade' => 'E0', 'step1' => 66044.00, 'step2' => 0.00, 'step3' => 0.00, 'step4' => 0.00, 'step5' => 0.00, 'step6' => 0.00, 'step7' => 0.00, 'step8' => 0.00],
                    ['salary_grade' => 'E1', 'step1' => 73282.00, 'step2' => 0.00, 'step3' => 0.00, 'step4' => 0.00, 'step5' => 0.00, 'step6' => 0.00, 'step7' => 0.00, 'step8' => 0.00],
                    ['salary_grade' => 'E2', 'step1' => 81796.00, 'step2' => 0.00, 'step3' => 0.00, 'step4' => 0.00, 'step5' => 0.00, 'step6' => 0.00, 'step7' => 0.00, 'step8' => 0.00],
                    ['salary_grade' => 'E3', 'step1' => 91300.00, 'step2' => 0.00, 'step3' => 0.00, 'step4' => 0.00, 'step5' => 0.00, 'step6' => 0.00, 'step7' => 0.00, 'step8' => 0.00],
                ],
            ],
            [
                'issuance_reference' => 'DBM Local Budget Circular No. 172, s. 2026',
                'tranche' => 4,
                'effectivity_date' => '2027-01-01',
                'employee_status' => 'REGULAR:ELECTIVE:CO-TERMINOUS:APPOINTED:TEMPORARY',
                'salary_schedules' => [
                    ['salary_grade' => '1', 'step1' => 14634.00, 'step2' => 14730.00, 'step3' => 14849.00, 'step4' => 14968.00, 'step5' => 15089.00, 'step6' => 15211.00, 'step7' => 15333.00, 'step8' => 15456.00],
                    ['salary_grade' => '2', 'step1' => 15522.00, 'step2' => 15636.00, 'step3' => 15752.00, 'step4' => 15869.00, 'step5' => 15986.00, 'step6' => 16103.00, 'step7' => 16223.00, 'step8' => 16342.00],
                    ['salary_grade' => '3', 'step1' => 16486.00, 'step2' => 16610.00, 'step3' => 16732.00, 'step4' => 16856.00, 'step5' => 16982.00, 'step6' => 17106.00, 'step7' => 17234.00, 'step8' => 17360.00],
                    ['salary_grade' => '4', 'step1' => 17506.00, 'step2' => 17636.00, 'step3' => 17767.00, 'step4' => 17898.00, 'step5' => 18031.00, 'step6' => 18163.00, 'step7' => 18298.00, 'step8' => 18433.00],
                    ['salary_grade' => '5', 'step1' => 18581.00, 'step2' => 18720.00, 'step3' => 18858.00, 'step4' => 18998.00, 'step5' => 19137.00, 'step6' => 19280.00, 'step7' => 19423.00, 'step8' => 19565.00],
                    ['salary_grade' => '6', 'step1' => 19716.00, 'step2' => 19862.00, 'step3' => 20009.00, 'step4' => 20158.00, 'step5' => 20307.00, 'step6' => 20456.00, 'step7' => 20609.00, 'step8' => 20761.00],
                    ['salary_grade' => '7', 'step1' => 20914.00, 'step2' => 21069.00, 'step3' => 21224.00, 'step4' => 21382.00, 'step5' => 21539.00, 'step6' => 21699.00, 'step7' => 21859.00, 'step8' => 22022.00],
                    ['salary_grade' => '8', 'step1' => 22423.00, 'step2' => 22627.00, 'step3' => 22832.00, 'step4' => 23038.00, 'step5' => 23246.00, 'step6' => 23456.00, 'step7' => 23668.00, 'step8' => 23883.00],
                    ['salary_grade' => '9', 'step1' => 24329.00, 'step2' => 24523.00, 'step3' => 24720.00, 'step4' => 24917.00, 'step5' => 25117.00, 'step6' => 25318.00, 'step7' => 25521.00, 'step8' => 25725.00],
                    ['salary_grade' => '10', 'step1' => 26917.00, 'step2' => 27131.00, 'step3' => 27347.00, 'step4' => 27565.00, 'step5' => 27786.00, 'step6' => 28007.00, 'step7' => 28230.00, 'step8' => 28456.00],
                    ['salary_grade' => '11', 'step1' => 31705.00, 'step2' => 31820.00, 'step3' => 32109.00, 'step4' => 32401.00, 'step5' => 32697.00, 'step6' => 32998.00, 'step7' => 33302.00, 'step8' => 33611.00],
                    ['salary_grade' => '12', 'step1' => 33947.00, 'step2' => 34069.00, 'step3' => 34357.00, 'step4' => 34648.00, 'step5' => 34943.00, 'step6' => 35242.00, 'step7' => 35544.00, 'step8' => 35850.00],
                    ['salary_grade' => '13', 'step1' => 36125.00, 'step2' => 36283.00, 'step3' => 36599.00, 'step4' => 36919.00, 'step5' => 37244.00, 'step6' => 37572.00, 'step7' => 37904.00, 'step8' => 38241.00],
                    ['salary_grade' => '14', 'step1' => 38764.00, 'step2' => 39141.00, 'step3' => 39523.00, 'step4' => 39910.00, 'step5' => 40300.00, 'step6' => 40696.00, 'step7' => 41097.00, 'step8' => 41503.00],
                    ['salary_grade' => '15', 'step1' => 42178.00, 'step2' => 42594.00, 'step3' => 43015.00, 'step4' => 43442.00, 'step5' => 43874.00, 'step6' => 44310.00, 'step7' => 44753.00, 'step8' => 45202.00],
                    ['salary_grade' => '16', 'step1' => 45694.00, 'step2' => 46152.00, 'step3' => 46615.00, 'step4' => 47084.00, 'step5' => 47559.00, 'step6' => 48040.00, 'step7' => 48528.00, 'step8' => 49020.00],
                    ['salary_grade' => '17', 'step1' => 49562.00, 'step2' => 50066.00, 'step3' => 50576.00, 'step4' => 51092.00, 'step5' => 51614.00, 'step6' => 52144.00, 'step7' => 52678.00, 'step8' => 53221.00],
                    ['salary_grade' => '18', 'step1' => 53818.00, 'step2' => 54371.00, 'step3' => 54933.00, 'step4' => 55499.00, 'step5' => 56075.00, 'step6' => 56657.00, 'step7' => 57246.00, 'step8' => 57842.00],
                    ['salary_grade' => '19', 'step1' => 59153.00, 'step2' => 59966.00, 'step3' => 60793.00, 'step4' => 61632.00, 'step5' => 62486.00, 'step6' => 63353.00, 'step7' => 64236.00, 'step8' => 65132.00],
                    ['salary_grade' => '20', 'step1' => 66052.00, 'step2' => 66970.00, 'step3' => 67904.00, 'step4' => 68853.00, 'step5' => 69818.00, 'step6' => 70772.00, 'step7' => 71727.00, 'step8' => 72671.00],
                    ['salary_grade' => '21', 'step1' => 73303.00, 'step2' => 74337.00, 'step3' => 75388.00, 'step4' => 76456.00, 'step5' => 77542.00, 'step6' => 78645.00, 'step7' => 79692.00, 'step8' => 80831.00],
                    ['salary_grade' => '22', 'step1' => 81796.00, 'step2' => 82963.00, 'step3' => 84151.00, 'step4' => 85356.00, 'step5' => 86582.00, 'step6' => 87746.00, 'step7' => 89011.00, 'step8' => 90295.00],
                    ['salary_grade' => '23', 'step1' => 91306.00, 'step2' => 92622.00, 'step3' => 93962.00, 'step4' => 95330.00, 'step5' => 96823.00, 'step6' => 98341.00, 'step7' => 99883.00, 'step8' => 101318.00],
                    ['salary_grade' => '24', 'step1' => 102603.00, 'step2' => 104209.00, 'step3' => 105841.00, 'step4' => 107500.00, 'step5' => 109185.00, 'step6' => 110898.00, 'step7' => 112533.00, 'step8' => 114301.00],
                    ['salary_grade' => '25', 'step1' => 116643.00, 'step2' => 118469.00, 'step3' => 120326.00, 'step4' => 122212.00, 'step5' => 124131.00, 'step6' => 126079.00, 'step7' => 128061.00, 'step8' => 130073.00],
                    ['salary_grade' => '26', 'step1' => 131807.00, 'step2' => 133870.00, 'step3' => 135968.00, 'step4' => 138100.00, 'step5' => 140268.00, 'step6' => 142469.00, 'step7' => 144707.00, 'step8' => 146983.00],
                    ['salary_grade' => '27', 'step1' => 148940.00, 'step2' => 151273.00, 'step3' => 153644.00, 'step4' => 155906.00, 'step5' => 158353.00, 'step6' => 160235.00, 'step7' => 162752.00, 'step8' => 165310.00],
                    ['salary_grade' => '28', 'step1' => 167129.00, 'step2' => 169752.00, 'step3' => 172418.00, 'step4' => 174797.00, 'step5' => 177545.00, 'step6' => 180339.00, 'step7' => 182660.00, 'step8' => 185537.00],
                    ['salary_grade' => '29', 'step1' => 187531.00, 'step2' => 190482.00, 'step3' => 193480.00, 'step4' => 196528.00, 'step5' => 199624.00, 'step6' => 202005.00, 'step7' => 205191.00, 'step8' => 208430.00],
                    ['salary_grade' => '30', 'step1' => 210718.00, 'step2' => 214038.00, 'step3' => 217207.00, 'step4' => 220425.00, 'step5' => 223691.00, 'step6' => 227224.00, 'step7' => 230595.00, 'step8' => 234240.00],
                ],
            ],
            [
                'issuance_reference' => 'DBM Local Budget Circular No. 172, s. 2026',
                'tranche' => 4,
                'effectivity_date' => '2027-01-01',
                'employee_status' => 'CASUAL',
                'salary_schedules' => [
                    ['salary_grade' => 'C3', 'step1' => 16478.00, 'step2' => 0.00, 'step3' => 0.00, 'step4' => 0.00, 'step5' => 0.00, 'step6' => 0.00, 'step7' => 0.00, 'step8' => 0.00],
                    ['salary_grade' => 'C4', 'step1' => 17490.00, 'step2' => 0.00, 'step3' => 0.00, 'step4' => 0.00, 'step5' => 0.00, 'step6' => 0.00, 'step7' => 0.00, 'step8' => 0.00],
                    ['salary_grade' => 'C6', 'step1' => 19712.00, 'step2' => 0.00, 'step3' => 0.00, 'step4' => 0.00, 'step5' => 0.00, 'step6' => 0.00, 'step7' => 0.00, 'step8' => 0.00],
                    ['salary_grade' => 'C8', 'step1' => 22418.00, 'step2' => 0.00, 'step3' => 0.00, 'step4' => 0.00, 'step5' => 0.00, 'step6' => 0.00, 'step7' => 0.00, 'step8' => 0.00],
                    ['salary_grade' => 'C9', 'step1' => 24310.00, 'step2' => 0.00, 'step3' => 0.00, 'step4' => 0.00, 'step5' => 0.00, 'step6' => 0.00, 'step7' => 0.00, 'step8' => 0.00],
                    ['salary_grade' => 'C1', 'step1' => 26906.00, 'step2' => 0.00, 'step3' => 0.00, 'step4' => 0.00, 'step5' => 0.00, 'step6' => 0.00, 'step7' => 0.00, 'step8' => 0.00],
                    ['salary_grade' => 'D1', 'step1' => 31702.00, 'step2' => 0.00, 'step3' => 0.00, 'step4' => 0.00, 'step5' => 0.00, 'step6' => 0.00, 'step7' => 0.00, 'step8' => 0.00],
                    ['salary_grade' => 'D2', 'step1' => 33946.00, 'step2' => 0.00, 'step3' => 0.00, 'step4' => 0.00, 'step5' => 0.00, 'step6' => 0.00, 'step7' => 0.00, 'step8' => 0.00],
                    ['salary_grade' => 'D4', 'step1' => 38764.00, 'step2' => 0.00, 'step3' => 0.00, 'step4' => 0.00, 'step5' => 0.00, 'step6' => 0.00, 'step7' => 0.00, 'step8' => 0.00],
                    ['salary_grade' => 'D5', 'step1' => 42174.00, 'step2' => 0.00, 'step3' => 0.00, 'step4' => 0.00, 'step5' => 0.00, 'step6' => 0.00, 'step7' => 0.00, 'step8' => 0.00],
                    ['salary_grade' => 'D7', 'step1' => 49544.00, 'step2' => 0.00, 'step3' => 0.00, 'step4' => 0.00, 'step5' => 0.00, 'step6' => 0.00, 'step7' => 0.00, 'step8' => 0.00],
                    ['salary_grade' => 'D8', 'step1' => 53812.00, 'step2' => 0.00, 'step3' => 0.00, 'step4' => 0.00, 'step5' => 0.00, 'step6' => 0.00, 'step7' => 0.00, 'step8' => 0.00],
                    ['salary_grade' => 'D9', 'step1' => 59136.00, 'step2' => 0.00, 'step3' => 0.00, 'step4' => 0.00, 'step5' => 0.00, 'step6' => 0.00, 'step7' => 0.00, 'step8' => 0.00],
                    ['salary_grade' => '20', 'step1' => 66044.00, 'step2' => 0.00, 'step3' => 0.00, 'step4' => 0.00, 'step5' => 0.00, 'step6' => 0.00, 'step7' => 0.00, 'step8' => 0.00],
                    ['salary_grade' => 'E1', 'step1' => 73282.00, 'step2' => 0.00, 'step3' => 0.00, 'step4' => 0.00, 'step5' => 0.00, 'step6' => 0.00, 'step7' => 0.00, 'step8' => 0.00],
                    ['salary_grade' => 'E2', 'step1' => 81796.00, 'step2' => 0.00, 'step3' => 0.00, 'step4' => 0.00, 'step5' => 0.00, 'step6' => 0.00, 'step7' => 0.00, 'step8' => 0.00],
                    ['salary_grade' => 'E3', 'step1' => 91300.00, 'step2' => 0.00, 'step3' => 0.00, 'step4' => 0.00, 'step5' => 0.00, 'step6' => 0.00, 'step7' => 0.00, 'step8' => 0.00],
                ],
            ],
        ];
    }
}
