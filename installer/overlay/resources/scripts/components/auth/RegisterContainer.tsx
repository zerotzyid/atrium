import React, { useEffect, useRef, useState } from 'react';
import { Link, RouteComponentProps } from 'react-router-dom';
import register from '@/api/auth/register';
import LoginFormContainer from '@/components/auth/LoginFormContainer';
import { useStoreState } from 'easy-peasy';
import { Formik, FormikHelpers } from 'formik';
import { object, ref, string } from 'yup';
import Field from '@/components/elements/Field';
import tw from 'twin.macro';
import Button from '@/components/elements/Button';
import Reaptcha from 'reaptcha';
import useFlash from '@/plugins/useFlash';

interface Values {
    name_first: string;
    name_last: string;
    email: string;
    username: string;
    password: string;
    password_confirmation: string;
}

const RegisterContainer = ({ history }: RouteComponentProps) => {
    const reaptchaRef = useRef<Reaptcha>(null);
    const [token, setToken] = useState('');

    const { clearFlashes, clearAndAddHttpError } = useFlash();
    const { enabled: recaptchaEnabled, siteKey } = useStoreState((state) => state.settings.data!.recaptcha);
    const registrationEnabled = useStoreState((state) => state.settings.data!.registration?.enabled ?? false);

    useEffect(() => {
        clearFlashes();
        if (!registrationEnabled) {
            history.replace('/auth/login');
        }
    }, [registrationEnabled]);

    const onSubmit = (values: Values, { setSubmitting }: FormikHelpers<Values>) => {
        clearFlashes();

        if (recaptchaEnabled && !token) {
            reaptchaRef.current!.execute().catch((error) => {
                console.error(error);
                setSubmitting(false);
                clearAndAddHttpError({ error });
            });

            return;
        }

        register({ ...values, recaptchaData: token })
            .then(() => {
                window.location.href = '/';
            })
            .catch((error) => {
                console.error(error);
                setToken('');
                if (reaptchaRef.current) reaptchaRef.current.reset();
                setSubmitting(false);
                clearAndAddHttpError({ error });
            });
    };

    return (
        <Formik
            onSubmit={onSubmit}
            initialValues={{
                name_first: '',
                name_last: '',
                email: '',
                username: '',
                password: '',
                password_confirmation: '',
            }}
            validationSchema={object().shape({
                name_first: string().required('Nama depan wajib diisi.'),
                name_last: string(),
                email: string().email('Email tidak valid.').required('Email wajib diisi.'),
                username: string()
                    .min(3, 'Username minimal 3 karakter.')
                    .matches(/^[\w\d.\-]+$/, 'Username hanya boleh huruf, angka, titik, dan tanda minus.')
                    .required('Username wajib diisi.'),
                password: string().min(8, 'Password minimal 8 karakter.').required('Password wajib diisi.'),
                password_confirmation: string()
                    .oneOf([ref('password')], 'Konfirmasi password tidak cocok.')
                    .required('Konfirmasi password wajib diisi.'),
            })}
        >
            {({ isSubmitting, setSubmitting, submitForm }) => (
                <LoginFormContainer title={'Daftar Akun'}>
                    <div className={'grid grid-cols-2 gap-3'}>
                        <Field type={'text'} label={'Nama Depan'} name={'name_first'} disabled={isSubmitting} />
                        <Field type={'text'} label={'Nama Belakang'} name={'name_last'} disabled={isSubmitting} />
                    </div>
                    <div css={tw`mt-5`}>
                        <Field type={'text'} label={'Email'} name={'email'} disabled={isSubmitting} />
                    </div>
                    <div css={tw`mt-5`}>
                        <Field type={'text'} label={'Username'} name={'username'} disabled={isSubmitting} />
                    </div>
                    <div css={tw`mt-5`}>
                        <Field type={'password'} label={'Password'} name={'password'} disabled={isSubmitting} />
                    </div>
                    <div css={tw`mt-5`}>
                        <Field
                            type={'password'}
                            label={'Konfirmasi Password'}
                            name={'password_confirmation'}
                            disabled={isSubmitting}
                        />
                    </div>
                    <div css={tw`mt-6`}>
                        <Button
                            type={'submit'}
                            size={'xlarge'}
                            isLoading={isSubmitting}
                            disabled={isSubmitting}
                            className={'w-full'}
                        >
                            Daftar
                        </Button>
                    </div>
                    {recaptchaEnabled && (
                        <Reaptcha
                            ref={reaptchaRef}
                            size={'invisible'}
                            sitekey={siteKey || '_invalid_key'}
                            onVerify={(response) => {
                                setToken(response);
                                submitForm();
                            }}
                            onExpire={() => {
                                setSubmitting(false);
                                setToken('');
                            }}
                        />
                    )}
                    <div css={tw`mt-5 text-center`}>
                        <Link
                            to={'/auth/login'}
                            className={'text-xs text-muted tracking-wide no-underline hover:text-ink transition-colors'}
                        >
                            Sudah punya akun? Masuk
                        </Link>
                    </div>
                </LoginFormContainer>
            )}
        </Formik>
    );
};

export default RegisterContainer;