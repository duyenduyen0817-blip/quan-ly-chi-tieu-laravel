<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class ReceiptOcrController extends Controller
{
    private const TIMEZONE = 'Asia/Ho_Chi_Minh';

    /** Số tiền hợp lệ của một hóa đơn (VND). */
    private const MIN_AMOUNT = 1000;
    private const MAX_AMOUNT = 10000000000;

    /**
     * Số tiền kiểu VND: "150.000", "1,250,000", "150000" (4-9 chữ số liền), kèm phần lẻ ",00" nếu có.
     * Không khớp khi nằm trong ngày tháng (05/12/2026, 2026-12-05) hoặc chuỗi số dài (SĐT, mã vạch).
     */
    private const MONEY_PATTERN = '/(?<![\d\/\-.,])(\d{1,3}(?:[.,]\d{3})+|\d{4,9})(?:[.,]\d{1,2})?(?![\d\/\-])/u';

    /** Đơn vị tiền ngay sau con số: đ, ₫, vnd, vnđ, đồng, d */
    private const CURRENCY_TAIL = '/^\s*(?:đ|₫|vnd|vnđ|đồng|dong|d)(?![\p{L}\d])/iu';

    /** Dòng nhiễu (điện thoại, mã số thuế, hotline...) - không dùng để lấy tổng tiền. */
    private const NOISE_LINE = '/tong\s*dai|hotline|\bsdt\b|\bdt\b|\btel\b|phone|\bmst\b|ma\s*so\s*thue|\bfax\b|\bstk\b|so\s*tai\s*khoan/';

    /** Dòng chứa từ khóa tổng tiền nhưng KHÔNG phải số phải trả (tiền khách đưa, tiền thối, giảm giá, tiêu đề cột...). */
    private const NOT_PAYABLE_LINE = '/khach\s*(?:dua|tra|thanh\s*toan)|tien\s*khach|tien\s*thoi|tien\s*thua|\bchange\b|giam\s*gia|discount|sub\s*total|tam\s*tinh|\bvat\b|\bthue\b|so\s*luong|don\s*gia|\bsl\b|ten\s*hang|\bdvt\b/';

    /** Nhóm từ khóa theo mức ưu tiên giảm dần (đã bỏ dấu, viết thường). */
    private const AMOUNT_KEYWORD_TIERS = [
        '/\b(?:tong\s*thanh\s*toan|tong\s*tien\s*thanh\s*toan|can\s*thanh\s*toan|phai\s*tra|tong\s*tien\s*phai\s*tra|grand\s*total|total\s*amount|amount\s*due)\b/',
        '/\b(?:tong\s*cong|tong\s*so\s*tien|tong\s*gia\s*tri|tong\s*tien)\b/',
        '/\b(?:thanh\s*toan|thanh\s*tien|total)\b/',
    ];

    /** Dòng ngày hết hạn / sản xuất - bỏ qua khi tìm ngày giao dịch. */
    private const DATE_SKIP_LINE = '/\b(?:hsd|nsx|exp|expiry|han\s*su\s*dung|han\s*dung|san\s*xuat|best\s*before)\b/';

    /** Dòng tiêu đề/thông tin chung - không dùng làm tên cửa hàng. */
    private const DESCRIPTION_SKIP_LINE = '/^(?:hoa\s*don|phieu|receipt|invoice|bill|mst|ma\s*so\s*thue|dia\s*chi|dc|sdt|dt|tel|phone|hotline|website|www|email|ngay|gio|date|time|so\s*hd|so\s*hoa\s*don|ban|thu\s*ngan|nhan\s*vien|khach|cam\s*on|stt|ten\s*hang|mat\s*hang|tong|thanh\s*toan)\b/';

    public function create(): View
    {
        return view('receipts.scan');
    }

    public function scan(Request $request): RedirectResponse
    {
        $maxKb = (int) config('services.ocr.max_kb', 1024);

        $request->validate([
            'receipt' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.$maxKb],
        ], [
            'receipt.required' => 'Vui lòng chọn ảnh hóa đơn trước khi quét.',
            'receipt.uploaded' => 'Tải ảnh lên thất bại (ảnh có thể vượt giới hạn upload của PHP). Vui lòng thử ảnh nhỏ hơn.',
            'receipt.file' => 'Tệp tải lên không hợp lệ.',
            'receipt.image' => 'Tệp tải lên phải là hình ảnh.',
            'receipt.mimes' => 'Chỉ hỗ trợ định dạng JPG, JPEG, PNG hoặc WEBP.',
            'receipt.max' => 'Dung lượng ảnh tối đa là '.round($maxKb / 1024, 1).' MB. Hãy cắt gọn hoặc nén ảnh rồi thử lại.',
        ]);

        $path = $request->file('receipt')->store('receipts', 'public');

        if ($path === false) {
            return $this->fail(null, 'Không lưu được ảnh lên máy chủ. Hãy kiểm tra quyền ghi của thư mục storage/app/public.');
        }

        $imageUrl = asset('storage/'.$path);
        $contents = Storage::disk('public')->get($path);

        if ($contents === null || $contents === '') {
            return $this->fail($imageUrl, 'Không đọc được nội dung ảnh vừa tải lên. Vui lòng thử lại.');
        }

        $apiKey = (string) config('services.ocr.key');

        if ($apiKey === '') {
            return $this->fail($imageUrl, 'Chưa cấu hình OCR_API_KEY trong file .env. Bạn vẫn có thể nhập thông tin giao dịch thủ công.');
        }

        try {
            $response = Http::timeout((int) config('services.ocr.timeout', 30))
                ->connectTimeout(10)
                ->attach('file', $contents, basename($path))
                ->post((string) config('services.ocr.url'), [
                    'apikey' => $apiKey,
                    'OCREngine' => (string) config('services.ocr.engine', 2),
                    'scale' => 'true',
                    'isOverlayRequired' => 'false',
                ]);
        } catch (ConnectionException $e) {
            Log::warning('OCR.space: không kết nối được.', ['error' => $e->getMessage()]);

            return $this->fail($imageUrl, 'Không kết nối được dịch vụ OCR (mạng chậm, bị chặn hoặc quá thời gian chờ). Bạn có thể nhập thông tin thủ công.');
        } catch (Throwable $e) {
            Log::error('OCR.space: lỗi không xác định khi gọi API.', ['error' => $e->getMessage()]);

            return $this->fail($imageUrl, 'Quá trình quét OCR gặp sự cố. Bạn có thể nhập thông tin giao dịch thủ công.');
        }

        if ($response->failed()) {
            Log::warning('OCR.space: HTTP lỗi.', [
                'status' => $response->status(),
                'body' => Str::limit($response->body(), 300),
            ]);

            $message = match (true) {
                in_array($response->status(), [401, 403], true) => 'Khóa API OCR không hợp lệ hoặc đã hết lượt dùng. Hãy kiểm tra OCR_API_KEY trong file .env.',
                $response->status() === 429 => 'Đã vượt giới hạn số lần gọi OCR. Vui lòng thử lại sau.',
                default => 'Dịch vụ OCR đang gặp sự cố (mã '.$response->status().'). Bạn có thể nhập thông tin thủ công.',
            };

            return $this->fail($imageUrl, $message);
        }

        $data = $response->json();

        if (! is_array($data)) {
            Log::warning('OCR.space: phản hồi không phải JSON.', ['body' => Str::limit($response->body(), 300)]);

            return $this->fail($imageUrl, 'Dịch vụ OCR trả về dữ liệu không hợp lệ. Vui lòng thử lại sau.');
        }

        if (filter_var($data['IsErroredOnProcessing'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $apiError = trim(implode(' ', (array) ($data['ErrorMessage'] ?? [])));
            Log::warning('OCR.space: lỗi xử lý.', ['error' => $apiError]);

            return $this->fail(
                $imageUrl,
                'Dịch vụ OCR không xử lý được ảnh'.($apiError !== '' ? ' ('.$apiError.')' : '').'. Hãy thử ảnh nét hơn hoặc nhập thủ công.'
            );
        }

        $rawText = '';

        foreach ((array) ($data['ParsedResults'] ?? []) as $parsed) {
            $rawText .= (string) ($parsed['ParsedText'] ?? '')."\n";
        }

        $rawText = trim($rawText);

        if ($rawText === '') {
            return $this->fail($imageUrl, 'Không tìm thấy chữ trên ảnh (ảnh có thể bị mờ, lóa hoặc quá tối). Bạn vẫn có thể nhập thông tin thủ công.');
        }

        return redirect()->route('receipts.scan')->with([
            'image_url' => $imageUrl,
            'raw_text' => $rawText,
            'extracted' => $this->extractReceiptData($rawText),
            'status' => 'Đã quét xong hóa đơn. Vui lòng kiểm tra và chỉnh sửa thông tin trước khi lưu giao dịch.',
        ]);
    }

    public function storeTransaction(Request $request): RedirectResponse
    {
        $validated = $request->validate(
            array_merge(
                ['type' => ['required', 'in:expense,income']],
                $this->transactionPayloadRules()
            ),
            array_merge(
                [
                    'type.required' => 'Vui lòng chọn loại giao dịch.',
                    'type.in' => 'Loại giao dịch không hợp lệ.',
                ],
                $this->transactionPayloadMessages()
            )
        );

        [$amountValue, $transactionDate, $note] = $this->normalizeTransactionPayload($validated);
        $userId = (int) $request->user()->id;

        try {
            DB::transaction(function () use ($userId, $validated, $amountValue, $transactionDate, $note): void {
                $wallet = Wallet::where('user_id', $userId)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->first();

                if (! $wallet) {
                    throw new RuntimeException('NO_WALLET');
                }

                if ($validated['type'] === 'expense' && (int) $wallet->balance < $amountValue) {
                    throw new RuntimeException('INSUFFICIENT_BALANCE');
                }

                Transaction::create([
                    'user_id' => $userId,
                    'wallet_id' => $wallet->id,
                    'type' => $validated['type'],
                    'amount' => $amountValue,
                    'transaction_date' => $transactionDate,
                    // Đối chiếu lại $fillable / migration bảng transactions: đổi thành 'description' nếu không có cột 'note'.
                    'note' => $note,
                ]);

                if ($validated['type'] === 'expense') {
                    $wallet->decrement('balance', $amountValue);
                } else {
                    $wallet->increment('balance', $amountValue);
                }
            });
        } catch (RuntimeException $e) {
            if ($e->getMessage() === 'NO_WALLET') {
                return redirect()
                    ->route('wallets.index')
                    ->withInput()
                    ->with('warning', 'Bạn chưa có ví nào. Hãy tạo ví trước khi lưu giao dịch từ hóa đơn.');
            }

            if ($e->getMessage() === 'INSUFFICIENT_BALANCE') {
                return back()
                    ->withInput()
                    ->with('warning', 'Số dư ví không đủ cho khoản chi này. Vui lòng kiểm tra lại số tiền hoặc ví.');
            }

            throw $e;
        }

        $request->session()->forget([
            'extracted',
            'ocr_transaction_draft',
            'ocr_draft',
            'raw_text',
            'image_url',
        ]);

        return redirect()
            ->route('receipts.scan')
            ->with('status', 'Đã lưu giao dịch từ hóa đơn và cập nhật số dư ví thành công.');
    }

    public function prepareTransaction(Request $request): RedirectResponse
    {
        $validated = $request->validate(
            $this->transactionPayloadRules(),
            $this->transactionPayloadMessages()
        );

        [$amountValue, $transactionDate, $note] = $this->normalizeTransactionPayload($validated);

        $draft = [
            'type' => 'expense',
            'amount' => $amountValue,
            'transaction_date' => $transactionDate,
            'note' => $note,
        ];

        $request->session()->put('ocr_transaction_draft', $draft);

        return redirect()
            ->route('receipts.scan')
            ->with('ocr_draft', $draft)
            ->withInput($request->only(['amount', 'transaction_date', 'description']))
            ->with(
                'status',
                'Đã chuẩn bị dữ liệu giao dịch (type: expense, amount: '.number_format($amountValue, 0, ',', '.').', transaction_date: '.$transactionDate.') vào session để sẵn sàng nối với form giao dịch.'
            );
    }

    /**
     * @return array<string, list<string>>
     */
    private function transactionPayloadRules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:'.self::MIN_AMOUNT, 'max:'.self::MAX_AMOUNT],
            'transaction_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function transactionPayloadMessages(): array
    {
        return [
            'amount.required' => 'Vui lòng nhập số tiền giao dịch.',
            'amount.numeric' => 'Số tiền giao dịch phải là dạng số.',
            'amount.min' => 'Số tiền giao dịch tối thiểu là '.number_format(self::MIN_AMOUNT, 0, ',', '.').'đ.',
            'amount.max' => 'Số tiền giao dịch vượt quá giới hạn cho phép.',
            'transaction_date.required' => 'Vui lòng chọn ngày giao dịch.',
            'transaction_date.date' => 'Ngày giao dịch không hợp lệ.',
            'description.max' => 'Nội dung ghi chú tối đa 1000 ký tự.',
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{0: int, 1: string, 2: string}
     */
    private function normalizeTransactionPayload(array $validated): array
    {
        $amountValue = (int) round((float) $validated['amount']);
        $transactionDate = Carbon::parse((string) $validated['transaction_date'], self::TIMEZONE)->toDateString();
        $note = trim((string) ($validated['description'] ?? ''));

        if ($note === '') {
            $note = 'Chi tiêu quét từ hóa đơn';
        }

        return [$amountValue, $transactionDate, $note];
    }

    private function fail(?string $imageUrl, string $message): RedirectResponse
    {
        $flash = ['warning' => $message];

        if ($imageUrl !== null) {
            $flash['image_url'] = $imageUrl;
        }

        return redirect()->route('receipts.scan')->with($flash);
    }

    /**
     * @return array{amount: ?string, transaction_date: string, description: string, notes: list<string>}
     */
    private function extractReceiptData(string $text): array
    {
        $lines = [];

        foreach (preg_split('/\R/u', $text) ?: [] as $line) {
            $line = trim(preg_replace('/\s+/u', ' ', $line) ?? '');

            if ($line !== '') {
                $lines[] = $line;
            }
        }

        $notes = [];

        [$amount, $guessed] = $this->extractAmount($lines);

        if ($amount === null) {
            $notes[] = 'Không tìm thấy tổng tiền trên hóa đơn. Vui lòng nhập số tiền thủ công.';
        } elseif ($guessed) {
            $notes[] = 'Không thấy dòng "Tổng cộng/Thanh toán". Số tiền được đoán từ số lớn nhất trên hóa đơn, vui lòng kiểm tra kỹ.';
        }

        $date = $this->extractDate($lines);

        if ($date === null) {
            $date = now(self::TIMEZONE)->toDateString();
            $notes[] = 'Không đọc được ngày trên hóa đơn. Hệ thống đang để ngày hôm nay, vui lòng kiểm tra lại.';
        }

        return [
            'amount' => $amount,
            'transaction_date' => $date,
            'description' => $this->extractDescription($lines),
            'notes' => $notes,
        ];
    }

    /**
     * @param  list<string>  $lines
     * @return array{0: ?string, 1: bool}  [số tiền (chuỗi số nguyên), có phải đoán không]
     */
    private function extractAmount(array $lines): array
    {
        $folded = array_map(fn (string $line) => $this->fold($line), $lines);

        foreach (self::AMOUNT_KEYWORD_TIERS as $tierPattern) {
            $candidate = null;

            foreach ($lines as $i => $line) {
                if (! preg_match($tierPattern, $folded[$i])
                    || preg_match(self::NOISE_LINE, $folded[$i])
                    || preg_match(self::NOT_PAYABLE_LINE, $folded[$i])) {
                    continue;
                }

                $values = $this->findMoney($line);

                // OCR hay tách nhãn và giá trị thành 2 dòng: lấy dòng kế tiếp nếu nó chỉ chứa một con số.
                if ($values === [] && isset($lines[$i + 1])) {
                    $next = preg_replace('/\b(?:vnd|vnđ|đồng)\b|[đ₫:]/iu', ' ', $lines[$i + 1]) ?? '';

                    if (preg_match('/^\s*[\d.,]+\s*$/', $next)) {
                        $values = $this->findMoney($next);
                    }
                }

                if ($values !== []) {
                    $candidate = end($values); // số bên phải nhất trên dòng; dòng xuất hiện sau cùng trong nhóm thắng
                }
            }

            if ($candidate !== null) {
                return [(string) $candidate, false];
            }
        }

        // Không có từ khóa: lấy số tiền lớn nhất có dạng tiền rõ ràng (có dấu phân cách hoặc kèm đ/VN).
        $best = null;

        foreach ($lines as $i => $line) {
            if (preg_match(self::NOISE_LINE, $folded[$i])) {
                continue;
            }

            foreach ($this->findMoney($line, strict: true) as $value) {
                if ($best === null || $value > $best) {
                    $best = $value;
                }
            }
        }

        return $best === null ? [null, false] : [(string) $best, true];
    }

    /**
     * @return list<int>
     */
    private function findMoney(string $line, bool $strict = false): array
    {
        if (! preg_match_all(self::MONEY_PATTERN, $line, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            return [];
        }

        $values = [];

        foreach ($matches as $match) {
            [$raw] = $match[1];
            [$full, $offset] = $match[0];

            $value = $this->parseMoney($raw);

            if ($value === null) {
                continue;
            }

            if ($strict) {
                $tail = substr($line, $offset + strlen($full), 12);
                $hasSeparator = preg_match('/[.,]/', $raw) === 1;
                $hasCurrency = preg_match(self::CURRENCY_TAIL, $tail) === 1;

                if (! $hasSeparator && ! $hasCurrency) {
                    continue;
                }
            }

            $values[] = $value;
        }

        return $values;
    }

    private function parseMoney(string $raw): ?int
    {
        if (str_starts_with($raw, '0')) {
            return null; // số bắt đầu bằng 0 thường là SĐT/mã, không phải tiền
        }

        $value = (int) preg_replace('/[.,]/', '', $raw);

        return ($value >= self::MIN_AMOUNT && $value <= self::MAX_AMOUNT) ? $value : null;
    }

    /**
     * @param  list<string>  $lines
     */
    private function extractDate(array $lines): ?string
    {
        $limit = now(self::TIMEZONE)->startOfDay()->addDay();

        $patterns = [
            // "Ngày 05 tháng 12 năm 2026"
            ['/ngay\s*(\d{1,2})\s*thang\s*(\d{1,2})\s*nam\s*(20\d{2})(?!\d)/', 'dmy'],
            // 05/12/2026, 05-12-2026, 05.12.2026
            ['/(?<!\d)(\d{1,2})\s*[\/\-.]\s*(\d{1,2})\s*[\/\-.]\s*(20\d{2})(?!\d)/', 'dmy'],
            // 2026-12-05, 2026/12/05
            ['/(?<!\d)(20\d{2})\s*[\/\-.]\s*(\d{1,2})\s*[\/\-.]\s*(\d{1,2})(?!\d)/', 'ymd'],
            // 05/12/26
            ['/(?<![\d\/\-.])(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{2})(?![\d\/\-])/', 'dmy2'],
        ];

        foreach ($lines as $line) {
            $folded = $this->fold($line);

            if (preg_match(self::DATE_SKIP_LINE, $folded)) {
                continue;
            }

            foreach ($patterns as [$pattern, $order]) {
                if (! preg_match($pattern, $folded, $m)) {
                    continue;
                }

                [$day, $month, $year] = match ($order) {
                    'ymd' => [(int) $m[3], (int) $m[2], (int) $m[1]],
                    'dmy2' => [(int) $m[1], (int) $m[2], 2000 + (int) $m[3]],
                    default => [(int) $m[1], (int) $m[2], (int) $m[3]],
                };

                if (! checkdate($month, $day, $year)) {
                    continue;
                }

                $date = now(self::TIMEZONE)->setDate($year, $month, $day)->startOfDay();

                if ($date->greaterThan($limit)) {
                    continue; // ngày ở tương lai: nhiều khả năng OCR đọc sai
                }

                return $date->toDateString();
            }
        }

        return null;
    }

    /**
     * @param  list<string>  $lines
     */
    private function extractDescription(array $lines): string
    {
        foreach (array_slice($lines, 0, 8) as $line) {
            $folded = $this->fold($line);

            if (preg_match_all('/[a-z]/', $folded) < 3
                || preg_match(self::DESCRIPTION_SKIP_LINE, $folded)
                || preg_match('/https?:|www\.|@/', $folded)) {
                continue;
            }

            return 'Hóa đơn: '.Str::limit($line, 100, '');
        }

        return 'Chi tiêu quét từ hóa đơn';
    }

    /** Bỏ dấu tiếng Việt và viết thường để so khớp từ khóa kể cả khi OCR làm mất dấu. */
    private function fold(string $text): string
    {
        return Str::lower(Str::ascii($text));
    }
}
