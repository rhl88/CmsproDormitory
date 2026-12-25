<?php

namespace App\Apps\CmsproDormitory\Services;

/**
 * 宿舍管理 · H5 访问地址服务
 *
 * 统一处理 H5 的访问模式（路径访问 / 域名绑定）、访问路径与绑定域名的
 * 规范化与预览地址计算，供路由注册、后台设置页与测试共用。
 */
class H5AccessService
{
    /**
     * 默认 H5 访问路径（保持旧地址 /h5/dormitory 兼容）
     */
    public const DEFAULT_H5_PATH = 'h5/dormitory';

    /**
     * 访问模式：路径访问
     */
    public const MODE_PATH = 'path';

    /**
     * 访问模式：域名绑定
     */
    public const MODE_DOMAIN = 'domain';

    /**
     * 读取字符串配置
     */
    public function get(string $key, string $default = ''): string
    {
        $value = cmspro_dormitory_config($key, $default);
        if ($value === null || $value === '') {
            return $default;
        }

        return (string) $value;
    }

    /**
     * 当前访问模式（仅允许 path / domain）
     */
    public function accessMode(): string
    {
        $mode = trim($this->get('access_mode', self::MODE_PATH));

        return $mode === self::MODE_DOMAIN ? self::MODE_DOMAIN : self::MODE_PATH;
    }

    /**
     * 路径访问模式下的相对路径（默认 h5/dormitory）
     */
    public function accessPath(): string
    {
        $path = $this->normalizePath($this->get('access_path', self::DEFAULT_H5_PATH));

        return $path !== '' ? $path : self::DEFAULT_H5_PATH;
    }

    /**
     * 域名绑定模式下的首个域名
     */
    public function accessDomain(): string
    {
        $domains = $this->domains();

        return $domains[0] ?? '';
    }

    /**
     * 域名绑定模式下的全部域名
     *
     * @return array<int,string>
     */
    public function domains(): array
    {
        $normalized = $this->normalizeDomain($this->get('access_domain', ''));
        if ($normalized === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $normalized))));
    }

    /**
     * H5 预览地址
     *
     * - 域名绑定且填写域名：https://首个域名/
     * - 路径访问：当前站点协议域名 + /访问路径
     */
    public function previewUrl(?string $origin = null): string
    {
        if ($this->accessMode() === self::MODE_DOMAIN && $this->accessDomain() !== '') {
            return 'https://' . $this->accessDomain() . '/';
        }

        $path = '/' . ltrim($this->accessPath(), '/');
        if ($origin !== null && trim($origin) !== '') {
            return rtrim(trim($origin), '/') . $path;
        }

        return url($path);
    }

    /**
     * 规范化访问路径：允许粘贴完整 URL，只保留相对路径、去掉首尾斜杠
     */
    public function normalizePath(string $value): string
    {
        $path = trim($value);
        if ($path === '') {
            return '';
        }

        if (preg_match('#^[a-z][a-z0-9+.\-]*://#i', $path) === 1) {
            $parsed = parse_url($path);
            $path = is_array($parsed) && isset($parsed['path']) ? (string) $parsed['path'] : '';
        }

        $path = preg_replace('~[?#].*$~', '', $path) ?? '';
        $path = str_replace('\\', '/', $path);
        $path = preg_replace('#/+#', '/', $path) ?? '';
        $path = trim($path, '/');
        // 仅允许 URL 路径安全字符，防止注入异常字符
        $path = preg_replace('#[^A-Za-z0-9._~\-/]#', '', $path) ?? '';

        return trim($path, '/');
    }

    /**
     * 规范化绑定域名：去掉协议、路径与端口后的多余内容，多个域名用英文逗号分隔
     */
    public function normalizeDomain(string $value): string
    {
        $parts = preg_split('/[\s,，;；]+/u', trim($value)) ?: [];
        $domains = [];

        foreach ($parts as $part) {
            $host = trim((string) $part);
            if ($host === '') {
                continue;
            }
            $host = preg_replace('#^[a-z][a-z0-9+.\-]*://#i', '', $host) ?? $host;
            $host = preg_replace('~[/?#].*$~', '', $host) ?? $host;
            $host = strtolower(trim($host, '.'));
            if ($host === '' || preg_match('/^[a-z0-9]([a-z0-9.\-]*[a-z0-9])?(:\d+)?$/i', $host) !== 1) {
                continue;
            }
            if (! in_array($host, $domains, true)) {
                $domains[] = $host;
            }
        }

        return implode(',', $domains);
    }
}