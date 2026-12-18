    /** Tiến độ ngân sách của một tháng: đã chi, còn lại, %, trạng thái. */
    public function budgetProgress(int $userId, int $month, int $year)
    {
        $rows = DB::table('transactions')
            ->where('user_id', $userId)
            ->where('type', 'expense')              // loại trừ 'transfer'
            ->whereMonth('transaction_date', $month)
            ->whereYear('transaction_date', $year)
            ->groupBy('category_id')
            ->selectRaw('category_id, SUM(amount) AS total')
            ->get();

        $spentByCategory = [];
        $totalSpent      = 0.0;

        foreach ($rows as $row) {
            $amount = (float) $row->total;
            $totalSpent += $amount;

            if ($row->category_id !== null) {
                $spentByCategory[(int) $row->category_id] = $amount;
            }
        }

        return Budget::with('category')
            ->where('user_id', $userId)
            ->where('month', $month)->where('year', $year)
            ->get()
            ->map(function (Budget $b) use ($spentByCategory, $totalSpent) {
                $used = $b->category_id === null
                    ? $totalSpent
                    : (float) ($spentByCategory[(int) $b->category_id] ?? 0);

                $limit   = (float) $b->amount;
                $percent = $limit > 0 ? round($used / $limit * 100, 1) : 0;
                [$status, $label, $color] = match (true) {
                    $percent >= 100 => ['over',    'Đã vượt mức',  'danger'],
                    $percent >= 80  => ['warning', 'Sắp vượt mức', 'warning'],
                    default         => ['safe',    'An toàn',      'success'],
                };

                return (object) [
                    'budget'    => $b,
                    'spent'     => $used,
                    'remaining' => $limit - $used,
                    'percent'   => $percent,
                    'status'    => $status,
                    'label'     => $label,
                    'color'     => $color,
                ];
            });
    }
