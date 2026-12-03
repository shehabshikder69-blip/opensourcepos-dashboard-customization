<?php

namespace App\Controllers;

use App\Libraries\MY_Migration;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Item;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

class Home extends Secure_Controller
{
    public function __construct()
    {
        $methodName = urldecode(service('request')->getUri()->getSegment(2));

        if ($methodName === 'logout') {
            $this->employee = model(Employee::class);
            return;
        }

        parent::__construct('home', null, 'home');
    }

    /**
     * @return string
     */
    public function getIndex(): string
    {
        $database = db_connect();
        $today = new \DateTimeImmutable('today');
        $tomorrow = $today->modify('+1 day');
        $dayStart = $today->format('Y-m-d H:i:s');
        $dayEnd = $tomorrow->format('Y-m-d H:i:s');

        $todayOrders = $database->table('sales')
            ->where('sale_time >=', $dayStart)
            ->where('sale_time <', $dayEnd)
            ->countAllResults();

        $todaySalesRow = $database->table('sales AS s')
            ->select('COALESCE(SUM(p.payment_amount - p.cash_refund), 0) AS total', false)
            ->join('sales_payments AS p', 'p.sale_id = s.sale_id', 'left')
            ->where('s.sale_time >=', $dayStart)
            ->where('s.sale_time <', $dayEnd)
            ->get()
            ->getRowArray();

        $weekStart = $today->modify('-6 days')->format('Y-m-d H:i:s');
        $recentSales = $database->table('sales AS s')
            ->select('DATE(s.sale_time) AS sale_day, COALESCE(SUM(p.payment_amount - p.cash_refund), 0) AS total', false)
            ->join('sales_payments AS p', 'p.sale_id = s.sale_id', 'left')
            ->where('s.sale_time >=', $weekStart)
            ->where('s.sale_time <', $dayEnd)
            ->groupBy('DATE(s.sale_time)', false)
            ->get()
            ->getResultArray();

        $dailyTotals = [];
        for ($offset = 0; $offset < 7; $offset++) {
            $date = $today->modify("-$offset days")->format('Y-m-d');
            $dailyTotals[$date] = 0.0;
        }

        foreach ($recentSales as $sale) {
            $dailyTotals[$sale['sale_day']] = (float) $sale['total'];
        }

        $hasForecastData = array_sum($dailyTotals) > 0;
        $averageDailySales = $hasForecastData ? array_sum($dailyTotals) / 7 : 0.0;
        $forecast = [];

        for ($offset = 1; $offset <= 7; $offset++) {
            $forecast[] = [
                'day' => $today->modify("+$offset days")->format('D'),
                'amount' => $averageDailySales
            ];
        }

        $loggedInEmployee = $this->employee->get_logged_in_employee_info();

        return view('home/home', [
            'dashboard' => [
                'today_sales' => (float) ($todaySalesRow['total'] ?? 0),
                'today_orders' => $todayOrders,
                'item_count' => model(Item::class)->get_total_rows(),
                'customer_count' => model(Customer::class)->get_total_rows(),
                'forecast' => $forecast,
                'has_forecast_data' => $hasForecastData,
                'can_view_sales_history' => $this->employee->has_grant('reports_sales', $loggedInEmployee->person_id)
            ]
        ]);
    }

    /**
     * Logs the currently logged in employee out of the system.  Used in app/Views/partial/header.php
     *
     * @return RedirectResponse
     * @noinspection PhpUnused
     */
    public function getLogout(): RedirectResponse
    {
        $this->employee->logout();
        return redirect()->to('login');
    }

    /**
     * Load the "change employee password" form
     *
     * @param int $employeeId
     * @return ResponseInterface|string
     */
    public function getChangePassword(int $employeeId = NEW_ENTRY): ResponseInterface|string
    {
        $loggedInEmployee = $this->employee->get_logged_in_employee_info();
        $currentPersonId = (int) $loggedInEmployee->person_id;

        $employeeId = $employeeId === NEW_ENTRY ? $currentPersonId : $employeeId;

        if (!$this->employee->isAdmin($currentPersonId) && $employeeId !== $currentPersonId) {
            return $this->response->setStatusCode(403)->setBody(lang('Employees.unauthorized_modify'));
        }

        $person_info = method_exists($this->employee, 'getInfo')
            ? $this->employee->getInfo($employeeId)
            : $this->employee->get_info($employeeId);
        foreach (get_object_vars($person_info) as $property => $value) {
            $person_info->$property = $value;
        }
        $data['person_info'] = $person_info;

        return view('home/form_change_password', $data);
    }

    /**
     * Change employee password
     *
     * @return ResponseInterface
     */
    public function postSave(int $employeeId = NEW_ENTRY): ResponseInterface
    {
        $currentUser = $this->employee->get_logged_in_employee_info();
        $currentPersonId = (int) $currentUser->person_id;

        $employeeId = $employeeId === NEW_ENTRY ? $currentPersonId : $employeeId;

        if (!$this->employee->isAdmin($currentPersonId) && $employeeId !== $currentPersonId) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => lang('Employees.unauthorized_modify')
            ]);
        }

        if (!empty($this->request->getPost('current_password')) && $employeeId != NEW_ENTRY) {
            if ($this->employee->check_password($this->request->getPost('username', FILTER_SANITIZE_FULL_SPECIAL_CHARS), $this->request->getPost('current_password'))) {
                // Validate password length BEFORE hashing
                $new_password = $this->request->getPost('password');

                if (strlen($new_password) < 8) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => lang('Employees.password_minlength'),
                        'id'      => NEW_ENTRY
                    ]);
                }

                $employee_data = [
                    'username'     => $this->request->getPost('username', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
                    'password'     => password_hash($new_password, PASSWORD_DEFAULT),
                    'hash_version' => 2
                ];

                if ($this->employee->change_password($employee_data, $employeeId)) {
                    return $this->response->setJSON([
                        'success' => true,
                        'message' => lang('Employees.successful_change_password'),
                        'id'      => $employeeId
                    ]);
                } else {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => lang('Employees.unsuccessful_change_password'),
                        'id'      => NEW_ENTRY
                    ]);
                }
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => lang('Employees.current_password_invalid'),
                    'id'      => NEW_ENTRY
                ]);
            }
        } else {
            return $this->response->setJSON([
                'success' => false,
                'message' => lang('Employees.current_password_invalid'),
                'id'      => NEW_ENTRY
            ]);
        }
    }
}
