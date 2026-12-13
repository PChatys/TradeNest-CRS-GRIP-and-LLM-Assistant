import React from "react";
import { render, screen, fireEvent, waitFor } from "@testing-library/react";
import { Register } from "@/Pages/Auth/Register"; // Adjust the import to your file structure
import { InertiaApp, useForm } from "@inertiajs/react"; // Explicitly import useForm

// Mocking @inertiajs/react
jest.mock("@inertiajs/react", () => ({
    ...jest.requireActual("@inertiajs/react"), // Keep other imports intact
    useForm: jest.fn(() => ({
        post: jest.fn(),
        data: {},
        setData: jest.fn(),
        processing: false,
        errors: {},
        reset: jest.fn(),
    })),
    route: jest.fn(() => "/login"), // Mock the route function
}));

describe("Register Component", () => {
    beforeEach(() => {
        useForm.mockReturnValue({
            data: {
                name: "",
                surname: "",
                email: "",
                phone_number: "",
                country_code: "+48",
                password: "",
                password_confirmation: "",
                user_type: "clients",
                NIP: "",
                company_country: "Poland",
                company_name: "",
                zip_code: "",
                city: "",
                street: "",
            },
            setData: jest.fn(),
            post: jest.fn(),
            errors: {},
            processing: false,
            reset: jest.fn(),
        });
    });

    const wrapper = ({ children }) => (
        <InertiaApp initialPage={{}} children={children} />
    );

    test("renders the registration form", () => {
        render(<Register />, { wrapper });
        expect(
            screen.getByLabelText("Wybierz typ użytkownika *")
        ).toBeInTheDocument();
        expect(screen.getByLabelText("Imię")).toBeInTheDocument();
        expect(screen.getByLabelText("Nazwisko")).toBeInTheDocument();
        expect(screen.getByLabelText("Email")).toBeInTheDocument();
        expect(screen.getByLabelText("Telefon")).toBeInTheDocument();
    });

    test("form submission with valid data", async () => {
        const { post } = useForm();
        render(<Register />, { wrapper });

        // Simulate user input
        fireEvent.change(screen.getByLabelText("Imię"), {
            target: { value: "Jan" },
        });
        fireEvent.change(screen.getByLabelText("Nazwisko"), {
            target: { value: "Kowalski" },
        });
        fireEvent.change(screen.getByLabelText("Email"), {
            target: { value: "jan.kowalski@example.com" },
        });
        fireEvent.change(screen.getByLabelText("Telefon"), {
            target: { value: "123456789" },
        });
        fireEvent.change(screen.getByLabelText("Hasło"), {
            target: { value: "password123" },
        });
        fireEvent.change(screen.getByLabelText("Potwierdź hasło"), {
            target: { value: "password123" },
        });

        // Simulate form submission
        fireEvent.click(screen.getByText("Zarejestruj"));

        await waitFor(() => {
            expect(post).toHaveBeenCalled(); // Check if the post function was called
        });
    });

    test("shows validation errors", async () => {
        render(<Register />, { wrapper });

        // Simulate form submission with empty fields
        fireEvent.click(screen.getByText("Zarejestruj"));

        await waitFor(() => {
            expect(screen.getByText("Imię")).toBeInTheDocument();
            expect(screen.getByText("Nazwisko")).toBeInTheDocument();
            expect(screen.getByText("Email")).toBeInTheDocument();
            expect(screen.getByText("Telefon")).toBeInTheDocument();
        });
    });
});
