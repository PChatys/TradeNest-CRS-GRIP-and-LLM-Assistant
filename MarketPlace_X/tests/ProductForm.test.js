import React from "react";
import { render, screen, fireEvent } from "@testing-library/react";
import "@testing-library/jest-dom";

import userEvent from "@testing-library/user-event";
import ProductForm from "./ProductForm";

describe("Product Form", () => {
    const mockHandleSubmit = jest.fn();
    const mockHandleChange = jest.fn();
    const mockHandleDimensionChange = jest.fn();
    const mockHandleMainCategoryChange = jest.fn();
    const mockHandleGroupCategoryChange = jest.fn();
    const mockHandleSubCategoryChange = jest.fn();
    const mockHandleImageChange = jest.fn();

    const mockProps = {
        handleSubmit: mockHandleSubmit,
        handleChange: mockHandleChange,
        handleDimensionChange: mockHandleDimensionChange,
        handleMainCategoryChange: mockHandleMainCategoryChange,
        handleGroupCategoryChange: mockHandleGroupCategoryChange,
        handleSubCategoryChange: mockHandleSubCategoryChange,
        handleImageChange: mockHandleImageChange,
        productData: {
            name: "",
            price: "",
            quantity: "",
            condition: "",
            main_category: "",
            group_category: "",
            category_id: "",
            length: "",
            width: "",
            height: "",
            weight: "",
            description: "",
        },
        mainCategories: [
            { main_category_id: 1, name: "Kategoria A" },
            { main_category_id: 2, name: "Kategoria B" },
        ],
        groupCategories: [
            { group_category_id: 1, name: "Grupa A" },
            { group_category_id: 2, name: "Grupa B" },
        ],
        subCategories: [
            { category_id: 1, name: "Podkategoria A" },
            { category_id: 2, name: "Podkategoria B" },
        ],
        selectedMainCategory: { name: "Kategoria A" },
        selectedGroupCategory: { name: "Grupa A" },
        imageNames: [],
        isSubmitting: false,
    };

    it("renders the form with all required fields", () => {
        render(<ProductForm {...mockProps} />);

        expect(screen.getByLabelText(/Nazwa Produktu/i)).toBeInTheDocument();
        expect(screen.getByLabelText(/Cena:/i)).toBeInTheDocument();
        expect(screen.getByLabelText(/Ilość:/i)).toBeInTheDocument();
        expect(screen.getByLabelText(/Stan:/i)).toBeInTheDocument();
        expect(screen.getByLabelText(/Kategoria Główna:/i)).toBeInTheDocument();
        expect(screen.getByLabelText(/Długość \(cm\):/i)).toBeInTheDocument();
        expect(screen.getByLabelText(/Szerokość \(cm\):/i)).toBeInTheDocument();
        expect(screen.getByLabelText(/Wysokość \(cm\):/i)).toBeInTheDocument();
        expect(screen.getByLabelText(/Waga \(kg\):/i)).toBeInTheDocument();
        expect(screen.getByLabelText(/Opis:/i)).toBeInTheDocument();
    });

    it("calls handleChange when text inputs are changed", async () => {
        render(<ProductForm {...mockProps} />);
        const nameInput = screen.getByLabelText(/Nazwa Produktu/i);

        await userEvent.type(nameInput, "Produkt Testowy");

        expect(mockHandleChange).toHaveBeenCalledTimes(15);
        expect(mockHandleChange).toHaveBeenCalled();
    });

    it("displays group categories when a main category is selected", () => {
        render(<ProductForm {...mockProps} />);
        expect(screen.getByLabelText(/Grupa Kategorii:/i)).toBeInTheDocument();
    });

    it("disables the submit button while submitting", () => {
        render(<ProductForm {...mockProps} isSubmitting={true} />);

        const submitButton = screen.getByRole("button", {
            name: /Dodawanie...|Dodaj Produkt/i,
        });

        expect(submitButton).toBeDisabled();
    });

    it("calls handleSubmit on form submission", () => {
        render(<ProductForm {...mockProps} />);
        const form = screen.getByRole("form");
        fireEvent.submit(form);

        expect(mockHandleSubmit).toHaveBeenCalled();
    });

    it("validates required fields", async () => {
        render(<ProductForm {...mockProps} />);

        const submitButton = screen.getByRole("button", {
            name: /Dodaj Produkt/i,
        });

        fireEvent.click(submitButton);

        expect(mockHandleSubmit).not.toHaveBeenCalledTimes(0);

        expect(screen.getByLabelText(/Nazwa Produktu/i)).toBeInvalid();
        expect(screen.getByLabelText(/Cena:/i)).toBeInvalid();
        expect(screen.getByLabelText(/Ilość:/i)).toBeInvalid();
        expect(screen.getByLabelText(/Stan:/i)).toBeInvalid();
        expect(screen.getByLabelText(/Kategoria Główna:/i)).toBeInvalid();
        expect(screen.getByLabelText(/Długość \(cm\):/i)).toBeInvalid();
        expect(screen.getByLabelText(/Szerokość \(cm\):/i)).toBeInvalid();
        expect(screen.getByLabelText(/Wysokość \(cm\):/i)).toBeInvalid();
        expect(screen.getByLabelText(/Waga \(kg\):/i)).toBeInvalid();
        expect(screen.getByLabelText(/Opis:/i)).toBeInvalid();
    });
});
