/**
 * Composable for formatting numbers in YouTube-style display
 */
export function useNumberFormat() {
    /**
     * Format a number with K/M/B suffix
     * 1234 → "1.2K", 1234567 → "1.2M", 59700000 → "59.7M"
     */
    function formatNumber(value) {
        if (value === null || value === undefined || isNaN(value)) return '0';

        const num = Number(value);

        if (num >= 1_000_000_000) {
            return (num / 1_000_000_000).toFixed(1).replace(/\.0$/, '') + 'B';
        }
        if (num >= 1_000_000) {
            return (num / 1_000_000).toFixed(1).replace(/\.0$/, '') + 'M';
        }
        if (num >= 1_000) {
            return (num / 1_000).toFixed(1).replace(/\.0$/, '') + 'K';
        }
        return num.toLocaleString();
    }

    /**
     * Format velocity (views per hour)
     * 3382.5 → "3.4K/h", 500 → "500/h"
     */
    function formatVelocity(viewsPerHour) {
        if (!viewsPerHour) return '0/h';
        return formatNumber(viewsPerHour) + '/h';
    }

    /**
     * Format outlier score
     * 1149.8 → "1149.8x", 10.5 → "10.5x"
     */
    function formatOutlier(score) {
        if (!score) return '0x';
        if (score >= 1000) {
            return Math.round(score) + 'x';
        }
        return Number(score).toFixed(1) + 'x';
    }

    /**
     * Format duration in seconds to MM:SS or HH:MM:SS
     * 39 → "0:39", 125 → "2:05", 3661 → "1:01:01"
     */
    function formatDuration(seconds) {
        if (!seconds) return '0:00';

        const h = Math.floor(seconds / 3600);
        const m = Math.floor((seconds % 3600) / 60);
        const s = seconds % 60;

        if (h > 0) {
            return `${h}:${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
        }
        return `${m}:${String(s).padStart(2, '0')}`;
    }

    /**
     * Format a date as relative time
     * "8 months ago", "2 days ago", "just now"
     */
    function formatRelativeTime(dateString) {
        if (!dateString) return '';

        const date = new Date(dateString);
        const now = new Date();
        const diffMs = now - date;
        const diffSecs = Math.floor(diffMs / 1000);
        const diffMins = Math.floor(diffSecs / 60);
        const diffHours = Math.floor(diffMins / 60);
        const diffDays = Math.floor(diffHours / 24);
        const diffMonths = Math.floor(diffDays / 30);
        const diffYears = Math.floor(diffDays / 365);

        if (diffYears >= 1) return diffYears === 1 ? '1 year ago' : `${diffYears} years ago`;
        if (diffMonths >= 1) return diffMonths === 1 ? '1 month ago' : `${diffMonths} months ago`;
        if (diffDays >= 1) return diffDays === 1 ? '1 day ago' : `${diffDays} days ago`;
        if (diffHours >= 1) return diffHours === 1 ? '1 hour ago' : `${diffHours} hours ago`;
        if (diffMins >= 1) return diffMins === 1 ? '1 minute ago' : `${diffMins} minutes ago`;
        return 'just now';
    }

    /**
     * Determine if a video is a Short (< 180 seconds)
     */
    function isShort(durationSeconds) {
        return durationSeconds > 0 && durationSeconds < 180;
    }

    return {
        formatNumber,
        formatVelocity,
        formatOutlier,
        formatDuration,
        formatRelativeTime,
        isShort,
    };
}
