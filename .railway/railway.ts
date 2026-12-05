import { defineRailway, mysql, project, service, volume } from 'railway/iac';

export default defineRailway(ctx => {
    const db = mysql('MySQL');
    const media = volume('Anniversary Media', { sizeMB: 1024 });
    const web = service('Anniversary', {
        start: '/var/www/anniversary/docker/start.sh',
        preDeploy: 'php artisan migrate --force',
        healthcheck: '/up',
        healthcheckTimeout: 60,
        volumeMounts: { '/data': media },
        env: {
            APP_NAME: 'A Mixtape for You',
            APP_ENV: 'production',
            APP_DEBUG: 'false',
            APP_KEY: ctx.shared.ANNIVERSARY_APP_KEY,
            APP_URL: ctx.shared.ANNIVERSARY_APP_URL,
            TRUSTED_PROXIES: '*',
            LOG_CHANNEL: 'stderr',
            DB_CONNECTION: 'mysql',
            DB_HOST: db.env.MYSQLHOST,
            DB_PORT: db.env.MYSQLPORT,
            DB_DATABASE: db.env.MYSQLDATABASE,
            DB_USERNAME: db.env.MYSQLUSER,
            DB_PASSWORD: db.env.MYSQLPASSWORD,
            SESSION_DRIVER: 'database',
            SESSION_SECURE_COOKIE: 'true',
            CACHE_STORE: 'database',
            QUEUE_CONNECTION: 'database',
            FILESYSTEM_DISK: 'local',
            ANNIVERSARY_MEDIA_ROOT: '/data/anniversary',
        },
    });

    return project('A Mixtape for You', { resources: [db, media, web] });
});