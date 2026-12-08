<?php

namespace MdBlog;

/**
 * منبع تصویر برای انتخابگر ویرایشگر (Pixabay، عکس‌های خود سایت، ...).
 */
interface ImageSource
{
    /** شناسه‌ی کوتاه انگلیسی، مثل pixabay یا gallery */
    public function key(): string;

    /** عنوان زبانه در انتخابگر */
    public function label(): string;

    /** راهنمای کوتاه زیر جعبه‌ی جست‌وجو (مثلاً «کلمه‌ی انگلیسی بنویس») */
    public function hint(): string;

    /** آیا جست‌وجو با بخش انگلیسی جای خالی (query) انجام بشه؟ وگرنه با توضیح فارسی */
    public function prefersQuery(): bool;

    /**
     * @return array{total:int, hits: array<int, array{id:string, thumb:string, title:string, width:int, height:int, data?:array}>}
     * thumb می‌تونه آدرس مستقیم یا خروجی Http\Admin::thumbUrl() باشه.
     */
    public function search(string $query, int $page, string $orientation): array;

    /** بایت‌های تصویر کوچک برای وقتی thumb از طریق سرور سایت نمایش داده می‌شه؛ در غیر این صورت null */
    public function thumb(string $ref): ?string;

    /**
     * انتخاب یک تصویر برای پست.
     * $target: inline (داخل متن) یا cover
     * @return array{markdown?:string, cover?:string, credit?:?string, alt?:string}
     */
    public function pick(array $hit, int $postId, string $alt, string $target): array;
}
