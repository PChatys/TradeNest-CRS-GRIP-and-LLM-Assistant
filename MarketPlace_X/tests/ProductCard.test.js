import React from "react";
import { render, screen } from "@testing-library/react";
import ProductCard from "@/Components/ProductCard";
import { MemoryRouter } from "react-router-dom";
import userEvent from "@testing-library/user-event";
import axios from "axios";

jest.mock("@/Hooks/useInView", () => ({
    __esModule: true,
    default: () => [null, true], // Zawsze jest w widoku
}));

jest.mock("axios");

global.route = (name, params) => {
    let url = `/${name}`;
    if (params) {
        url += "?" + new URLSearchParams(params).toString();
    }
    return url;
};

beforeAll(() => {
    global.IntersectionObserver = class {
        constructor() {}
        observe() {}
        unobserve() {}
        disconnect() {}
    };

    axios.post.mockResolvedValue({ data: { success: true } });
});

const mockProduct = {
    product_id: 1,
    name: "Testowy Produkt",
    description: "To jest przykładowy opis produktu.",
    price: 99.99,
    condition: "Nowy",
    image_product: [{ path: "/images/test-product.jpg" }],
    product_rating: [{ average_rating: "4.5", count_rating: 10 }],
};

const mockProductWithoutImage = {
    ...mockProduct,
    image_product: [],
};

const mockProductWithoutRating = {
    ...mockProduct,
    product_rating: [],
};

const mockAuth = { user: { id: 1, name: "Testowy Użytkownik" } };
const mockAuthWithoutUser = null;

describe("ProductCard Component", () => {
    it("renders product details correctly", () => {
        render(
            <MemoryRouter>
                <ProductCard product={mockProduct} auth={mockAuth} />
            </MemoryRouter>
        );

        expect(screen.getByText(/Testowy Produkt/i)).toBeInTheDocument();
        expect(
            screen.getByText(/To jest przykładowy opis produktu./i)
        ).toBeInTheDocument();
        expect(screen.getByText(/99.99 zł/i)).toBeInTheDocument();
        expect(screen.getByText(/Stan: Nowy/i)).toBeInTheDocument();

        const image = screen.getByRole("img", { name: /Testowy Produkt/i });
        expect(image).toHaveAttribute("src", "/images/test-product.jpg");

        expect(screen.getAllByText(/4.5/i).length).toBeGreaterThan(0);
        expect(screen.getAllByText(/\(10 ocen\)/i).length).toBeGreaterThan(0);

        const addToCartButton = screen.getByRole("button", {
            name: /Dodaj do koszyka/i,
        });
        expect(addToCartButton).toBeInTheDocument();
    });

    it("calls addToCart function when the button is clicked", async () => {
        render(
            <MemoryRouter>
                <ProductCard product={mockProduct} auth={mockAuth} />
            </MemoryRouter>
        );

        const addToCartButton = screen.getByRole("button", {
            name: /Dodaj do koszyka/i,
        });

        await userEvent.click(addToCartButton);

        expect(axios.post).toHaveBeenCalledWith("/api/basket/add", {
            user_id: mockAuth.user.id,
            product_id: mockProduct.product_id,
            quantity: 1,
        });
    });

    it("renders correctly when product has no image", () => {
        render(
            <MemoryRouter>
                <ProductCard
                    product={mockProductWithoutImage}
                    auth={mockAuth}
                />
            </MemoryRouter>
        );

        // Powinien pojawić się placeholder zamiast obrazka
        const image = screen.getByRole("img", { name: /Testowy Produkt/i });
        expect(image).toHaveAttribute(
            "src",
            "../../images/digital-picture.png"
        );
    });

    it("renders correctly when product has no rating", () => {
        render(
            <MemoryRouter>
                <ProductCard
                    product={mockProductWithoutRating}
                    auth={mockAuth}
                />
            </MemoryRouter>
        );

        // Nie powinno być ocen
        expect(screen.queryByText(/4.5/i)).not.toBeInTheDocument();
        expect(screen.queryByText(/\(10 ocen\)/i)).not.toBeInTheDocument();
    });

    it("renders product link correctly", () => {
        render(
            <MemoryRouter>
                <ProductCard product={mockProduct} auth={mockAuth} />
            </MemoryRouter>
        );

        const link = screen.getByRole("link", { name: /Testowy Produkt/i });
        expect(link).toHaveAttribute(
            "href",
            expect.stringContaining(
                "/product?productName=testowy-produkt&productId=1"
            )
        );
    });
});
