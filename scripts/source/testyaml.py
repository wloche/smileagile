import yaml
fname = "data.yaml"

# dct = {"Jan": {"score": 3, "city": "Karvina"}, "David": {"score": 33, "city": "Brno"}}

# with open(fname, "w") as f:
#     yaml.dump(dct, f)

with open(fname) as f:
    newdct = yaml.load(f, Loader=yaml.FullLoader)

# print newdct
newdct["Pipi"]["Tipi"] = {"score": 1000039, "city": "Paris"}

with open(fname, "w") as f:
    yaml.dump(newdct, f)