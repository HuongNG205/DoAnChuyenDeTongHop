<?php

namespace Tests\Unit;

use App\Support\HtmlSanitizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

/**
 * Test thuần PHP (không khởi động Laravel, không database) cho bộ lọc HTML của rich editor.
 * Đây là lớp chặn XSS cho nội dung ticket/phản hồi, nên cần test kỹ.
 */
class HtmlSanitizerTest extends TestCase
{
    private HtmlSanitizer $sanitizer;

    protected function setUp(): void
    {
        parent::setUp();

        // Truyền thư mục cache riêng để không phụ thuộc storage_path() của Laravel.
        $this->sanitizer = new HtmlSanitizer(sys_get_temp_dir().'/helpdesk-purifier-test');
    }

    #[TestDox('Lọc script và liên kết nguy hiểm, giữ nội dung an toàn')]
    public function test_clean_removes_script_and_unsafe_links_but_keeps_safe_content(): void
    {
        $html = '<p>Xin chào</p><script>alert(1)</script>'
            .'<a href="javascript:alert(1)">bấm</a>'
            .'<a href="https://example.com/x">liên kết</a>';

        $clean = $this->sanitizer->clean($html);

        $this->ghiNhan('HTML sau khi lọc', $clean);
        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringContainsString('<p>Xin chào</p>', $clean);           // tiếng Việt không bị vỡ
        $this->assertStringContainsString('href="https://example.com/x"', $clean);
        $this->assertStringContainsString('target="_blank"', $clean);            // mở tab mới
        $this->assertStringContainsString('noopener', $clean);
    }

    #[TestDox('Chuẩn hóa danh sách của trình soạn thảo')]
    public function test_clean_converts_quill_lists_and_trims_empty_paragraphs(): void
    {
        // Quill 2 xuất mọi loại danh sách thành <ol><li data-list="...">; bộ lọc phải tách lại thành <ul>/<ol> đúng loại.
        $quillList = '<ol>'
            .'<li data-list="bullet"><span class="ql-ui" contenteditable="false"></span>Item one</li>'
            .'<li data-list="ordered"><span class="ql-ui" contenteditable="false"></span>Item two</li>'
            .'</ol>';

        $clean = $this->sanitizer->clean($quillList);

        $this->assertSame('<ul><li>Item one</li></ul><ol><li>Item two</li></ol>', $this->ghiNhan('Danh sách sau khi chuyển', $clean));

        // Dòng trống thừa ở đầu/cuối (Quill sinh <p><br></p>) bị bỏ, dòng trống ở giữa nội dung thì giữ.
        $this->assertSame('<p>Nội dung</p>', $this->sanitizer->clean('<p><br></p><p>Nội dung</p><p><br></p>'));

        // Dữ liệu không phải chuỗi hoặc chỉ có khoảng trắng => chuỗi rỗng.
        $this->assertSame('', $this->sanitizer->clean('   '));
        $this->assertSame('', $this->sanitizer->clean(null));
        $this->assertSame('', $this->sanitizer->clean(['<p>x</p>']));
    }

    public static function blankCases(): array
    {
        return [
            'chuỗi rỗng' => ['', true],
            'chỉ có <br>' => ['<p><br></p>', true],
            'chỉ có &nbsp;' => ['<p>&nbsp;</p>', true],
            'chỉ có khoảng trắng' => ['<p>   </p>', true],
            'có chữ' => ['<p>Xin chào</p>', false],
            'chữ nằm trong thẻ định dạng' => ['<p><strong>x</strong></p>', false],
        ];
    }

    #[DataProvider('blankCases')]
    #[TestDox('Nhận biết nội dung rỗng')]
    public function test_is_blank_detects_rich_text_without_any_visible_text(string $html, bool $expected): void
    {
        $this->assertSame($expected, $this->ghiNhan('isBlank', $this->sanitizer->isBlank($html)));
    }

    #[TestDox('Địa chỉ web dạng chữ được chuyển thành liên kết bấm được')]
    public function test_clean_turns_plain_urls_into_links(): void
    {
        $this->ghiNhan('Mong đợi', 'Địa chỉ https://example.com trở thành liên kết');
        $clean = $this->ghiNhan('Đầu ra thực tế', $this->sanitizer->clean('<p>Xem https://example.com nhé</p>'));

        $this->assertStringContainsString('href="https://example.com"', $clean);
    }

    #[TestDox('Nhiều dòng trống liên tiếp được gộp thành một')]
    public function test_clean_collapses_consecutive_empty_lines(): void
    {
        $this->ghiNhan('Mong đợi', 'Giữa hai đoạn chỉ còn 1 dòng trống');
        $clean = $this->ghiNhan('Đầu ra thực tế', $this->sanitizer->clean('<p>A</p><p><br></p><p><br></p><p><br></p><p>B</p>'));

        $this->assertSame(1, substr_count($clean, '<br'));
    }
}
