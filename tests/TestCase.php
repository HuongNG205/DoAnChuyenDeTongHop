<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestDox;
use ReflectionMethod;

/**
 * Ghi "kết quả thực tế" của từng test vào storage/logs/test-report.md:
 * mọi request HTTP (tự động) và các giá trị truyền vào ghiNhan().
 */
abstract class TestCase extends BaseTestCase
{
    private const REPORT = __DIR__.'/../storage/logs/test-report.md';

    private static bool $reportStarted = false;

    private static ?string $currentClass = null;

    private array $results = [];

    /** Ghi một giá trị vào báo cáo rồi trả lại chính giá trị đó. */
    protected function ghiNhan(string $label, mixed $value): mixed
    {
        $text = is_string($value) ? $value : json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $this->results[] = "{$label}: ".mb_strimwidth(str_replace(["\r", "\n"], ' ', $text), 0, 200, '…');

        return $value;
    }

    /** Kiểm tra form bị từ chối thì người dùng được đưa về đúng trang vừa gửi. */
    protected function ghiNhanQuayLai(TestResponse $response, string $from): void
    {
        $this->ghiNhan('Mong đợi', 'Chuyển về trang trước đó');
        $response->assertRedirect($from);
        $this->ghiNhan('Đầu ra thực tế', 'Chuyển về trang trước đó');
    }

    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $response = parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);

        $line = 'HTTP '.$response->getStatusCode();

        if ($response->isRedirect()) {
            $line .= ' → '.(parse_url($response->headers->get('Location'), PHP_URL_PATH) ?: '/');
            $errors = app('session.store')->get('errors');

            // Lỗi trong session có thể là ViewErrorBag hoặc mảng (khi serialization = json).
            $messages = match (true) {
                is_array($errors) => collect($errors)->pluck('messages')->flatten()->all(),
                $errors !== null => $errors->all(),
                default => [],
            };

            if ($messages) {
                $line .= ' | Lỗi: '.implode('; ', $messages);
            } elseif ($status = app('session.store')->get('status')) {
                $line .= " | Thông báo: {$status}";
            }
        }

        $this->ghiNhan(strtoupper($method).' '.(parse_url($uri, PHP_URL_PATH) ?: '/'), $line);

        return $response;
    }

    protected function tearDown(): void
    {
        $this->writeReport();

        parent::tearDown();
    }

    private function writeReport(): void
    {
        if (! self::$reportStarted) {
            self::$reportStarted = true;
            @mkdir(dirname(self::REPORT), 0775, true);
            file_put_contents(self::REPORT, '# Kết quả chạy test – '.date('Y-m-d H:i P')."\n");
        }

        $text = '';

        if (self::$currentClass !== static::class) {
            self::$currentClass = static::class;
            $text .= "\n## ".static::class."\n";
        }

        $attributes = (new ReflectionMethod($this, $this->name()))->getAttributes(TestDox::class);
        $title = $attributes ? $attributes[0]->newInstance()->text() : $this->name();

        foreach ($this->providedData() as $value) {
            $title = $this->dataName() === '' ? $title : "{$title} [{$this->dataName()}]";
            break;
        }

        $state = match (true) {
            $this->status()->isSuccess() => 'ĐẠT',
            $this->status()->isSkipped() => 'BỎ QUA',
            default => 'KHÔNG ĐẠT – '.$this->status()->message(),
        };

        $assertions = static::getCount();

        $text .= "\n### {$title}\n- Kết quả: {$state} ({$assertions} kiểm tra)\n";

        foreach ($this->results as $line) {
            $text .= "- {$line}\n";
        }

        file_put_contents(self::REPORT, $text, FILE_APPEND);
    }
}
