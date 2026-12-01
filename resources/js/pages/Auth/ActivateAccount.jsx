import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link, useForm } from '@inertiajs/react';

export default function ActivateAccount({ email, expired, action }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        password: '',
        password_confirmation: '',
    });

    const submit = (e) => {
        e.preventDefault();
        post(action, {
            onFinish: () => reset('password', 'password_confirmation'),
        });
    };

    if (expired) {
        return (
            <GuestLayout>
                <Head title="Enlace vencido" />

                <div className="mb-6">
                    <h1 className="text-2xl font-bold text-gray-900">Este enlace ya no es válido</h1>
                    <p className="mt-2 text-sm text-gray-500">
                        El enlace de bienvenida venció o la cuenta ya fue activada. Pedile al administrador que te
                        reenvíe el correo de bienvenida, o iniciá sesión si ya configuraste tu contraseña.
                    </p>
                </div>

                <Link
                    href={route('login')}
                    className="text-sm font-medium text-gray-700 underline hover:text-gray-900"
                >
                    Ir a iniciar sesión
                </Link>
            </GuestLayout>
        );
    }

    return (
        <GuestLayout>
            <Head title="Activar cuenta" />

            <div className="mb-6">
                <h1 className="text-2xl font-bold text-gray-900">Activá tu cuenta</h1>
                <p className="mt-1 text-sm text-gray-500">Elegí una contraseña segura para tu cuenta.</p>
            </div>

            <form onSubmit={submit} className="space-y-5">
                <div>
                    <InputLabel htmlFor="email" value="Correo electrónico" />
                    <TextInput
                        id="email"
                        type="email"
                        name="email"
                        value={email}
                        className="mt-1 block w-full bg-gray-50"
                        autoComplete="username"
                        readOnly
                    />
                </div>

                <div>
                    <InputLabel htmlFor="password" value="Nueva contraseña" />
                    <TextInput
                        id="password"
                        type="password"
                        name="password"
                        value={data.password}
                        className="mt-1 block w-full"
                        autoComplete="new-password"
                        isFocused={true}
                        onChange={(e) => setData('password', e.target.value)}
                    />
                    <InputError message={errors.password} className="mt-2" />
                </div>

                <div>
                    <InputLabel htmlFor="password_confirmation" value="Confirmar contraseña" />
                    <TextInput
                        type="password"
                        id="password_confirmation"
                        name="password_confirmation"
                        value={data.password_confirmation}
                        className="mt-1 block w-full"
                        autoComplete="new-password"
                        onChange={(e) => setData('password_confirmation', e.target.value)}
                    />
                    <InputError message={errors.password_confirmation} className="mt-2" />
                </div>

                <PrimaryButton className="w-full justify-center py-2.5" disabled={processing}>
                    Activar cuenta
                </PrimaryButton>
            </form>
        </GuestLayout>
    );
}
