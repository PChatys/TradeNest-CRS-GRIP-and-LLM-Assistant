import React from "react";
import { Link } from "@inertiajs/react";
import ApplicationLogo from "@/Components/ApplicationLogo";
import Footer from "@/Components/Footer";
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import { faMagnifyingGlass } from "@fortawesome/free-solid-svg-icons";
import "../../css/Index.css";

const NotFound = () => {
    return (
        <>
            <div className="NotFound-top">
                <Link href="/">
                    <ApplicationLogo />
                </Link>
            </div>
            <div className="NotFound-center">
                <p className="NotFound-text">Nic tu nie ma</p>
                <FontAwesomeIcon
                    icon={faMagnifyingGlass}
                    className="NotFound-icon"
                />
            </div>

            <Footer />
        </>
    );
};

export default NotFound;
