import http from '@/api/http';

export interface RegisterData {
    name_first: string;
    name_last?: string;
    email: string;
    username: string;
    password: string;
    password_confirmation: string;
    recaptchaData?: string;
}

export default (data: RegisterData): Promise<void> =>
    http.post('/auth/register', data).then(() => undefined);