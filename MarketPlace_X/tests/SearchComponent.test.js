import React from "react";
import { render, screen, fireEvent } from "@testing-library/react";
import "@testing-library/jest-dom";
import SearchComponent from "@/Components/SearchComponent";

describe("SearchComponent", () => {
    const mockLocation = "/search-results";
    const mockTerm = "searchTerm";

    beforeEach(() => {
        sessionStorage.clear();
    });

    it("renders the input field correctly", () => {
        render(<SearchComponent term={mockTerm} location={mockLocation} />);

        const input = screen.getByPlaceholderText("Szukaj...");
        expect(input).toBeInTheDocument();
        expect(input).toHaveValue("");
    });

    it("loads initial value from sessionStorage", () => {
        sessionStorage.setItem(mockTerm, "Test Value");
        render(<SearchComponent term={mockTerm} location={mockLocation} />);

        const input = screen.getByPlaceholderText("Szukaj...");
        expect(input).toHaveValue("Test Value");
    });

    it("updates sessionStorage when typing", () => {
        render(<SearchComponent term={mockTerm} location={mockLocation} />);
        const input = screen.getByPlaceholderText("Szukaj...");

        fireEvent.change(input, { target: { value: "Nowe wyszukiwanie" } });

        expect(sessionStorage.getItem(mockTerm)).toBe("Nowe wyszukiwanie");
    });

    it("clears the input and removes sessionStorage entry when clear button is clicked", () => {
        render(<SearchComponent term={mockTerm} location={mockLocation} />);
        const input = screen.getByPlaceholderText("Szukaj...");
        fireEvent.change(input, { target: { value: "Test" } });

        const clearButton = screen.getByRole("button");
        fireEvent.click(clearButton);

        expect(input).toHaveValue("");
        expect(sessionStorage.getItem(mockTerm)).toBeNull();
    });

    it("redirects on Enter key press when input is not empty", () => {
        delete window.location;
        window.location = { href: "" };

        render(<SearchComponent term={mockTerm} location={mockLocation} />);
        const input = screen.getByPlaceholderText("Szukaj...");

        fireEvent.change(input, { target: { value: "Test" } });
        fireEvent.keyDown(input, { key: "Enter", code: "Enter" });

        expect(window.location.href).toBe(mockLocation);
    });

    it("clears search on Enter key press when input is empty", () => {
        render(<SearchComponent term={mockTerm} location={mockLocation} />);
        const input = screen.getByPlaceholderText("Szukaj...");

        fireEvent.keyDown(input, { key: "Enter", code: "Enter" });

        expect(input).toHaveValue("");
        expect(sessionStorage.getItem(mockTerm)).toBeNull();
    });
});
