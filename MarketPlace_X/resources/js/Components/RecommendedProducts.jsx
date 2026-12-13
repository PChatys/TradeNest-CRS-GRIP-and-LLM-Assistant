import React, { useState, useEffect, useRef } from "react";
import ProductCard from "@/Components/ProductCard";
import Loading from "@/Components/Loading";
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import { faArrowLeft, faArrowRight } from "@fortawesome/free-solid-svg-icons";
import "../../css/RecentlyViewed.css";

export default function RecommendedProducts({ auth }) {
  const [products, setProducts] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const recentlyViewedRef = useRef(null);
  const [isHovered, setIsHovered] = useState(false);

  useEffect(() => {
    if (!auth?.user?.id) {
      setLoading(false);
      return;
    }

    const fetchRecommendations = async () => {
      setLoading(true);
      try {
        // 1. Pobieramy samo ID i Score z API w Pythonie (Flask)
        const pythonResponse = await fetch(
          `http://10.114.15.201:5000/api/recommend/${auth.user.id}`,
        );

        if (!pythonResponse.ok) {
          throw new Error("Błąd pobierania rekomendacji z serwera Pythona.");
        }

        const data = await pythonResponse.json();

        if (data.recommendations && data.recommendations.length > 0) {
          // 2. Pobieramy pełne dane o produkcie z Laravela dla każdego ID z rekomendacji
          const detailedProductsPromises = data.recommendations.map(
            async (rec) => {
              try {
                // Zakładam, że routing w Laravelu jest w pliku api.php, stąd prefix /api/
                const laravelResponse = await fetch(
                  `/api/products/${rec.product_id}`,
                );

                if (!laravelResponse.ok) {
                  return null; // Zwracamy null, jeśli produkt nie istnieje lub został usunięty
                }

                const productData = await laravelResponse.json();

                // Niektóre konfiguracje Laravela pakują odpowiedź w obiekt 'data' (np. przy użyciu Resource)
                // Zabezpieczamy się pobierając productData.data lub bezpośrednio productData
                const finalProduct = productData.data || productData;

                return finalProduct;
              } catch (err) {
                console.error(
                  `Błąd API Laravela dla produktu ${rec.product_id}:`,
                  err,
                );
                return null;
              }
            },
          );

          // Czekamy na zakończenie wszystkich równoległych zapytań do Laravela
          const detailedProducts = await Promise.all(detailedProductsPromises);

          // 3. Odfiltrowujemy ewentualne nulle (np. produkty, które zwróciły błąd 404)
          const validProducts = detailedProducts.filter(
            (product) => product !== null,
          );

          setProducts(validProducts);
        } else {
          setProducts([]);
        }

        setError(null);
      } catch (error) {
        console.error("Błąd podczas ładowania rekomendacji:", error);
        setError(error.message || "Wystąpił błąd.");
      } finally {
        setLoading(false);
      }
    };

    fetchRecommendations();
  }, [auth]);

  const scrollLeft = () => {
    const container = recentlyViewedRef.current;
    const productWidth = container.querySelector(".product-card").offsetWidth;
    const visibleProductsCount = Math.floor(
      container.offsetWidth / productWidth,
    );
    container.scrollBy({
      left: -(visibleProductsCount * productWidth),
      behavior: "smooth",
    });
  };

  const scrollRight = () => {
    const container = recentlyViewedRef.current;
    const productWidth = container.querySelector(".product-card").offsetWidth;
    const visibleProductsCount = Math.floor(
      container.offsetWidth / productWidth,
    );
    container.scrollBy({
      left: visibleProductsCount * productWidth,
      behavior: "smooth",
    });
  };

  // Całkowite ukrycie komponentu dla niezalogowanych
  if (!auth?.user?.id) {
    return null;
  }

  if (loading) {
    return (
      <div className="recently-viewed-container">
        <Loading />
      </div>
    );
  }

  return (
    <>
      {products.length > 0 ? (
        <div
          className="recently-viewed-container"
          onMouseEnter={() => setIsHovered(true)}
          onMouseLeave={() => setIsHovered(false)}
        >
          <h1 className="h1-title">Polecane specjalnie dla Ciebie</h1>
          <div className="recently-viewed-grid-wrapper">
            {isHovered && products.length > 0 && (
              <>
                <FontAwesomeIcon
                  icon={faArrowLeft}
                  className="scroll-arrow left"
                  onClick={scrollLeft}
                />
                <FontAwesomeIcon
                  icon={faArrowRight}
                  className="scroll-arrow right"
                  onClick={scrollRight}
                />
              </>
            )}
            <div className="recently-viewed-grid" ref={recentlyViewedRef}>
              {products.map((product) => {
                // Zabezpieczenie na wypadek braku zdjęć z bazy Laravela
                const imageProduct =
                  product.image_product && product.image_product.length > 0
                    ? [{ path: product.image_product[0].path }]
                    : [{ path: "/images/placeholder.webp" }];

                return (
                  <ProductCard
                    product={{
                      product_id: product.product_id || product.id, // Dopasowanie klucza z Laravela
                      name: product.name,
                      price: product.price,
                      image_product: imageProduct,
                    }}
                    key={`rec-${product.product_id || product.id}`}
                    auth={auth}
                  />
                );
              })}
            </div>
          </div>
        </div>
      ) : null}
    </>
  );
}
