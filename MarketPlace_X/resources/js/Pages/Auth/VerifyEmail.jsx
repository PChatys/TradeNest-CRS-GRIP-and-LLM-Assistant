import GuestLayout from "@/Layouts/GuestLayout";
{
    /* Strona po wysłaniu email z linkiem veryfikacyjnym */
}
import PrimaryButton from "@/Components/PrimaryButton";
import { Head, Link, useForm } from "@inertiajs/react";

export default function VerifyEmail({ status }) {
    const { post, processing } = useForm({});

    const submit = (e) => {
        e.preventDefault();

        post(route("verification.send"));
    };

    return (
        <GuestLayout>
            <Head title="Email Verification" />

            <div className="mb-4 text-sm text-[#eeeeee]">
                Dziękujemy za rejestrację! Zanim zaczniemy, Sprawdz skrzynkę
                mailową i kliknij w link weryfikacyjny, który wysłaliśmy na Twój
                adres email. Jeśli nie otrzymałeś wiadomości, możemy wysłać Ci
                kolejną.
            </div>

            {status === "verification-link-sent" && (
                <div className="mb-4 font-medium text-sm text-green-600">
                    Wysłaliśmy nowy link weryfikacyjny na adres email podany
                    podczas rejestracji.
                </div>
            )}

            <form onSubmit={submit}>
                <div className="mt-4 flex items-center justify-between">
                    <PrimaryButton disabled={processing}>
                        Wyślij ponownie email weryfikacyjny{" "}
                    </PrimaryButton>

                    <Link
                        href={route("logout")}
                        method="post"
                        as="button"
                        className="underline text-sm text-[#eeeeee] hover:text-[#b0b0b0] rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"
                    >
                        Wyloguj
                    </Link>
                </div>
            </form>
        </GuestLayout>
    );
}
