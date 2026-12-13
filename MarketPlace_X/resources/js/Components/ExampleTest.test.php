import React from "react";
import { render, screen } from "@testing-library/react";
import ExampleComponent from "@/Components/ExampleComponent";
import "@testing-library/jest-dom";

test("renders the button with correct label", () => {
    render(<ExampleComponent label="Click me" />);

    // Sprawdzamy, czy tekst "Click me" znajduje się w komponencie
    const buttonElement = screen.getByText(/click me/i);
    expect(buttonElement).toBeInTheDocument();
});
